<?php

namespace App\Extensions;

use App\Core\Extensions\Contracts\ExtensionManagerContract;
use App\Core\Extensions\Services\ExtensionConfigService;
use App\Core\Modules\ServiceProtection;
use Illuminate\Support\ServiceProvider;

/**
 * Base service provider for MGV Commerce extensions.
 *
 * Extensions should extend this class and register only their own bindings,
 * routes, migrations, and config — never mutate core tables destructively.
 * Use safeBind/safeSingleton so protected core services cannot be rebound.
 */
abstract class ExtensionServiceProvider extends ServiceProvider
{
    /**
     * Extension identifier from extension.json (vendor/package).
     */
    abstract public function extensionId(): string;

    /**
     * Merge package defaults with persisted admin/DB config.
     *
     * @param  array<string, mixed>  $config
     */
    protected function mergeExtensionConfig(array $config): void
    {
        if ($this->app->bound(ExtensionConfigService::class)) {
            $this->app->make(ExtensionConfigService::class)->mergeAndApply($this->extensionId(), $config);

            return;
        }

        $key = 'extensions.'.str_replace('/', '.', $this->extensionId());
        $existing = config($key, []);
        config([$key => array_replace_recursive(is_array($existing) ? $existing : [], $config)]);
    }

    protected function loadExtensionMigrations(string $absolutePath): void
    {
        if (is_dir($absolutePath)) {
            $this->loadMigrationsFrom($absolutePath);
        }
    }

    protected function safeBind(string $abstract, mixed $concrete = null, bool $shared = false): void
    {
        $this->protection()->assertCanBind($abstract);
        $this->app->bind($abstract, $concrete, $shared);
    }

    protected function safeSingleton(string $abstract, mixed $concrete = null): void
    {
        $this->protection()->assertCanBind($abstract);
        $this->app->singleton($abstract, $concrete);
    }

    /**
     * Gate extension routes/features so deactivated packages stop responding
     * even if a long-lived worker still has the provider loaded.
     */
    protected function extensionIsActive(): bool
    {
        try {
            return app(ExtensionManagerContract::class)
                ->isActive($this->extensionId());
        } catch (\Throwable) {
            return false;
        }
    }

    private function protection(): ServiceProtection
    {
        return $this->app->make(ServiceProtection::class);
    }
}
