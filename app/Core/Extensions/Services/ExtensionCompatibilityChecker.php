<?php

namespace App\Core\Extensions\Services;

use App\Core\Extensions\Data\ExtensionManifest;
use App\Core\Extensions\Data\ExtensionValidationResult;
use App\Core\Extensions\Enums\ExtensionStatus;
use App\Core\Extensions\Models\InstalledExtension;
use App\Core\Modules\ModuleRegistry;
use App\Core\Version\ApplicationVersion;
use Composer\Semver\Semver;

class ExtensionCompatibilityChecker
{
    public function __construct(
        private readonly ApplicationVersion $version,
        private readonly ModuleRegistry $modules,
        private readonly ExtensionTrustChecker $trust,
    ) {}

    public function validate(ExtensionManifest $manifest): ExtensionValidationResult
    {
        $errors = [];
        $warnings = [];
        $trusted = $this->trust->isTrusted($manifest);

        if (! $trusted) {
            $errors[] = 'Extension is not trusted. Install it as a Composer path/VCS package under extensions/{vendor}/{name} so its service provider is autoloadable.';
        }

        $phpConstraint = (string) ($manifest->requires['php'] ?? '^8.3');
        if (! $this->satisfiesConstraint(PHP_VERSION, $phpConstraint)) {
            $errors[] = "Requires PHP {$phpConstraint}; running ".PHP_VERSION.'.';
        }

        $mgvConstraint = (string) ($manifest->requires['mgv'] ?? '^1.0');
        $core = $this->normalizeCoreVersion($this->version->current());
        if (! $this->satisfiesConstraint($core, $mgvConstraint)) {
            $errors[] = "Requires MGV core {$mgvConstraint}; installed version is {$this->version->current()}.";
        }

        foreach ($manifest->requires['modules'] ?? [] as $moduleId) {
            if (! $this->modules->has($moduleId)) {
                $errors[] = "Required module [{$moduleId}] is not registered.";
            } elseif (! $this->modules->isEnabled($moduleId)) {
                $errors[] = "Required module [{$moduleId}] is not enabled.";
            }
        }

        foreach ($manifest->dependencies as $dependencyId) {
            $dep = InstalledExtension::query()->where('identifier', $dependencyId)->first();
            if (! $dep || $dep->status !== ExtensionStatus::Active) {
                $errors[] = "Required extension dependency [{$dependencyId}] is not active.";
            }
        }

        if ($manifest->provider !== '' && $trusted && ! class_exists($manifest->provider)) {
            $errors[] = "Service provider [{$manifest->provider}] is not autoloadable.";
        }

        if ($manifest->cssEntries() === [] && $manifest->jsEntries() === []) {
            $warnings[] = 'No CSS/JS assets declared in the manifest.';
        }

        return new ExtensionValidationResult(
            compatible: $errors === [],
            errors: $errors,
            warnings: $warnings,
            manifest: $manifest,
            trusted: $trusted,
        );
    }

    private function satisfiesConstraint(string $version, string $constraint): bool
    {
        $version = $this->normalizeCoreVersion($version);

        if (class_exists(Semver::class)) {
            try {
                return Semver::satisfies($version, $constraint);
            } catch (\Throwable) {
                // Fall through to simple compare for caret-less pins.
            }
        }

        $normalizedConstraint = ltrim(trim($constraint), '^~>=< ');

        return version_compare($version, $this->normalizeCoreVersion($normalizedConstraint), '>=');
    }

    private function normalizeCoreVersion(string $version): string
    {
        $version = ltrim(trim($version), 'v');
        // Strip stability suffixes for comparison (1.0.0-dev → 1.0.0).
        if (str_contains($version, '-')) {
            $version = explode('-', $version, 2)[0];
        }

        return $version !== '' ? $version : '0.0.0';
    }
}
