<?php

namespace App\Core\Themes\Contracts;

use App\Core\Themes\ThemeCompatibilityResult;
use App\Core\Themes\ThemeManifest;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

interface ThemeManagerContract
{
    public function active(): string;

    public function fallback(): string;

    public function activeManifest(): ThemeManifest;

    /**
     * @return Collection<string, ThemeManifest>
     */
    public function discover(): Collection;

    public function find(string $identifier): ?ThemeManifest;

    public function path(?string $theme = null): string;

    public function viewsPath(?string $theme = null): string;

    public function componentsPath(?string $theme = null): string;

    public function register(): void;

    /**
     * @param  array<string, mixed>  $data
     */
    public function view(string $name, array $data = []): View;

    public function viewExists(string $name, ?string $theme = null): bool;

    /**
     * @return list<string>
     */
    public function viteEntries(?string $theme = null): array;

    public function validate(string $identifier): ThemeCompatibilityResult;

    public function activate(string $identifier): ThemeManifest;

    public function deactivate(string $identifier): void;

    public function isActive(string $identifier): bool;
}
