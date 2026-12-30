<?php

namespace App\Core\Extensions\Services;

use App\Core\Extensions\Contracts\ExtensionManagerContract;
use App\Core\Extensions\Data\ExtensionManifest;
use App\Core\Extensions\Data\ExtensionValidationResult;
use App\Core\Extensions\Enums\ExtensionStatus;
use App\Core\Extensions\Exceptions\ExtensionException;
use App\Core\Extensions\Models\InstalledExtension;
use App\Core\Logging\ActivityLogger;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ExtensionManager implements ExtensionManagerContract
{
    /** @var array<string, true> */
    private array $registeredProviders = [];

    public function __construct(
        private readonly Application $app,
        private readonly ExtensionDiscovery $discovery,
        private readonly ExtensionCompatibilityChecker $compatibility,
        private readonly ExtensionTrustChecker $trust,
        private readonly ExtensionMigrator $migrator,
        private readonly ExtensionAssetRegistrar $assets,
        private readonly ActivityLogger $activity,
    ) {}

    public function discover(): Collection
    {
        return $this->discovery->all();
    }

    public function find(string $identifier): ?ExtensionManifest
    {
        return $this->discovery->find($identifier);
    }

    public function validate(string $identifier): ExtensionValidationResult
    {
        $manifest = $this->find($identifier);

        if (! $manifest) {
            return ExtensionValidationResult::failed("Extension [{$identifier}] was not found.");
        }

        return $this->compatibility->validate($manifest);
    }

    public function install(string $identifier): InstalledExtension
    {
        $manifest = $this->requireManifest($identifier);
        $validation = $this->compatibility->validate($manifest);

        if (! $validation->trusted) {
            throw ExtensionException::notTrusted($identifier);
        }

        if (! $validation->compatible) {
            throw ExtensionException::incompatible($identifier, implode(' ', $validation->errors));
        }

        $existing = $this->record($identifier);
        if ($existing && $existing->isInstalled() && $existing->status !== ExtensionStatus::Failed) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($manifest, $identifier) {
                $record = InstalledExtension::query()->updateOrCreate(
                    ['identifier' => $identifier],
                    [
                        'package_name' => $manifest->packageName,
                        'name' => $manifest->name,
                        'version' => $manifest->version,
                        'type' => $manifest->type,
                        'status' => ExtensionStatus::Installed,
                        'provider' => $manifest->provider,
                        'path' => $manifest->path,
                        'manifest' => $manifest->toArray(),
                        'config' => $manifest->config,
                        'last_error' => null,
                        'installed_at' => now(),
                    ],
                );

                $this->migrator->migrate($manifest);

                $this->activity->log('extension.installed', [
                    'extension' => $identifier,
                    'version' => $manifest->version,
                ]);

                return $record->fresh();
            });
        } catch (Throwable $exception) {
            InstalledExtension::query()->updateOrCreate(
                ['identifier' => $identifier],
                [
                    'package_name' => $manifest->packageName,
                    'name' => $manifest->name,
                    'version' => $manifest->version,
                    'type' => $manifest->type,
                    'status' => ExtensionStatus::Failed,
                    'provider' => $manifest->provider,
                    'path' => $manifest->path,
                    'manifest' => $manifest->toArray(),
                    'config' => $manifest->config,
                    'last_error' => $exception->getMessage(),
                    'installed_at' => null,
                    'activated_at' => null,
                ],
            );

            throw ExtensionException::installFailed($identifier, $exception->getMessage());
        }
    }

    public function uninstall(string $identifier): void
    {
        $manifest = $this->requireManifest($identifier);
        $record = $this->record($identifier);

        if ($record?->isActive()) {
            $this->deactivate($identifier);
        }

        try {
            $this->migrator->rollback($manifest);
        } catch (Throwable $exception) {
            report($exception);
        }

        InstalledExtension::query()->where('identifier', $identifier)->delete();

        $this->activity->log('extension.uninstalled', [
            'extension' => $identifier,
        ]);
    }

    public function activate(string $identifier): InstalledExtension
    {
        $manifest = $this->requireManifest($identifier);
        $validation = $this->compatibility->validate($manifest);

        if (! $validation->trusted) {
            throw ExtensionException::notTrusted($identifier);
        }

        if (! $validation->compatible) {
            throw ExtensionException::incompatible($identifier, implode(' ', $validation->errors));
        }

        $record = $this->record($identifier);

        if (! $record || ! $record->isInstalled()) {
            $record = $this->install($identifier);
        }

        if ($record->isActive()) {
            return $record;
        }

        // Persist active status before registering so providers can gate on isActive().
        $record->forceFill([
            'status' => ExtensionStatus::Active,
            'activated_at' => now(),
            'version' => $manifest->version,
            'last_error' => null,
        ])->save();

        try {
            $this->registerProvider($manifest);
        } catch (Throwable $exception) {
            $record->forceFill([
                'status' => ExtensionStatus::Installed,
                'activated_at' => null,
                'last_error' => $exception->getMessage(),
            ])->save();

            throw $exception;
        }

        $this->activity->log('extension.activated', [
            'extension' => $identifier,
            'version' => $manifest->version,
        ]);

        return $record->fresh();
    }

    public function deactivate(string $identifier): InstalledExtension
    {
        $record = $this->record($identifier);

        if (! $record) {
            throw ExtensionException::notFound($identifier);
        }

        if (! $record->isActive()) {
            return $record;
        }

        // Prevent deactivating when other active extensions depend on this one.
        $dependents = InstalledExtension::query()
            ->where('status', ExtensionStatus::Active)
            ->where('identifier', '!=', $identifier)
            ->get()
            ->filter(function (InstalledExtension $ext) use ($identifier) {
                $deps = $ext->manifest['dependencies'] ?? $ext->manifest['requires']['extensions'] ?? [];

                return in_array($identifier, (array) $deps, true);
            });

        if ($dependents->isNotEmpty()) {
            $names = $dependents->pluck('identifier')->implode(', ');
            throw ExtensionException::incompatible($identifier, "Active dependents require it: {$names}.");
        }

        $record->forceFill([
            'status' => ExtensionStatus::Installed,
            'activated_at' => null,
        ])->save();

        $this->activity->log('extension.deactivated', [
            'extension' => $identifier,
        ]);

        return $record->fresh();
    }

    public function isActive(string $identifier): bool
    {
        if (! Schema::hasTable('mgv_extensions')) {
            return false;
        }

        return InstalledExtension::query()
            ->where('identifier', $identifier)
            ->where('status', ExtensionStatus::Active)
            ->exists();
    }

    public function installed(): Collection
    {
        if (! Schema::hasTable('mgv_extensions')) {
            return collect();
        }

        return InstalledExtension::query()->orderBy('identifier')->get();
    }

    public function registerActiveProviders(): void
    {
        if (! Schema::hasTable('mgv_extensions')) {
            return;
        }

        $active = InstalledExtension::query()
            ->where('status', ExtensionStatus::Active)
            ->orderBy('identifier')
            ->get();

        foreach ($active as $record) {
            $manifest = $this->find($record->identifier);
            if (! $manifest) {
                continue;
            }

            $validation = $this->compatibility->validate($manifest);
            if (! $validation->compatible) {
                $record->forceFill([
                    'status' => ExtensionStatus::Installed,
                    'last_error' => implode(' ', $validation->errors),
                    'activated_at' => null,
                ])->save();

                continue;
            }

            $this->registerProvider($manifest);
        }
    }

    public function registerActiveAssets(): void
    {
        if (! Schema::hasTable('mgv_extensions')) {
            return;
        }

        $manifests = InstalledExtension::query()
            ->where('status', ExtensionStatus::Active)
            ->orderBy('identifier')
            ->get()
            ->map(fn (InstalledExtension $record) => $this->find($record->identifier))
            ->filter();

        $this->assets->register($manifests);
    }

    private function requireManifest(string $identifier): ExtensionManifest
    {
        $manifest = $this->find($identifier);

        if (! $manifest) {
            throw ExtensionException::notFound($identifier);
        }

        return $manifest;
    }

    private function record(string $identifier): ?InstalledExtension
    {
        if (! Schema::hasTable('mgv_extensions')) {
            return null;
        }

        return InstalledExtension::query()->where('identifier', $identifier)->first();
    }

    private function registerProvider(ExtensionManifest $manifest): void
    {
        if (isset($this->registeredProviders[$manifest->provider])) {
            return;
        }

        if (! class_exists($manifest->provider)) {
            throw ExtensionException::incompatible($manifest->id, "Provider [{$manifest->provider}] is not autoloadable.");
        }

        $this->app->register($manifest->provider);
        $this->registeredProviders[$manifest->provider] = true;
    }
}
