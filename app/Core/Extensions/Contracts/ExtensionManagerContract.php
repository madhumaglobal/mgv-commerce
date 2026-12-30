<?php

namespace App\Core\Extensions\Contracts;

use App\Core\Extensions\Data\ExtensionManifest;
use App\Core\Extensions\Data\ExtensionValidationResult;
use App\Core\Extensions\Models\InstalledExtension;
use Illuminate\Support\Collection;

interface ExtensionManagerContract
{
    /**
     * @return Collection<string, ExtensionManifest>
     */
    public function discover(): Collection;

    public function find(string $identifier): ?ExtensionManifest;

    public function validate(string $identifier): ExtensionValidationResult;

    public function install(string $identifier): InstalledExtension;

    public function uninstall(string $identifier): void;

    public function activate(string $identifier): InstalledExtension;

    public function deactivate(string $identifier): InstalledExtension;

    public function isActive(string $identifier): bool;

    /**
     * @return Collection<int, InstalledExtension>
     */
    public function installed(): Collection;

    /**
     * Register service providers for active extensions (boot-time).
     */
    public function registerActiveProviders(): void;

    /**
     * Publish/register CSS/JS assets for active extensions.
     */
    public function registerActiveAssets(): void;
}
