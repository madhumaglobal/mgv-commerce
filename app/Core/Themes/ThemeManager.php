<?php

namespace App\Core\Themes;

use App\Core\Configuration\ConfigurationManager;
use App\Core\Themes\Contracts\ThemeManagerContract;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View as ViewFacade;
use InvalidArgumentException;
use RuntimeException;

class ThemeManager implements ThemeManagerContract
{
    private string $active;

    private string $fallback;

    private bool $registered = false;

    public function __construct(
        private readonly ConfigurationManager $configuration,
        private readonly ThemeDiscovery $discovery,
        private readonly ThemeCompatibilityValidator $validator,
    ) {
        $this->fallback = (string) config('mgv.themes.fallback', 'default');
        $this->active = $this->resolveActive(
            (string) $this->configuration->get('theme', config('mgv.theme', $this->fallback))
        );
    }

    public function active(): string
    {
        return $this->active;
    }

    public function fallback(): string
    {
        return $this->fallback;
    }

    public function activeManifest(): ThemeManifest
    {
        $manifest = $this->find($this->active);

        if ($manifest instanceof ThemeManifest) {
            return $manifest;
        }

        $fallback = $this->find($this->fallback);

        if ($fallback instanceof ThemeManifest) {
            return $fallback;
        }

        throw new RuntimeException('No active or fallback theme manifest is available.');
    }

    public function discover(): Collection
    {
        return $this->discovery->all();
    }

    public function find(string $identifier): ?ThemeManifest
    {
        return $this->discovery->find($identifier);
    }

    public function path(?string $theme = null): string
    {
        $root = rtrim((string) config('mgv.themes.path', base_path('themes')), DIRECTORY_SEPARATOR);

        return $root.DIRECTORY_SEPARATOR.($theme ?? $this->active);
    }

    public function viewsPath(?string $theme = null): string
    {
        return $this->path($theme).'/views';
    }

    public function componentsPath(?string $theme = null): string
    {
        return $this->path($theme).'/components';
    }

    public function register(): void
    {
        try {
            $this->registerNamespaces($this->active);
            $this->registered = true;
        } catch (\Throwable $exception) {
            Log::error('Failed to register active theme; attempting fallback.', [
                'theme' => $this->active,
                'message' => $exception->getMessage(),
            ]);

            if ($this->active !== $this->fallback) {
                $this->active = $this->fallback;
                $this->registerNamespaces($this->fallback);
                $this->registered = true;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function view(string $name, array $data = []): View
    {
        if (! $this->registered) {
            $this->register();
        }

        /** @var ViewFactory $factory */
        $factory = app('view');

        if ($factory->exists('theme::'.$name)) {
            return $factory->make('theme::'.$name, $data);
        }

        abort(500, "Theme view [{$name}] is missing for theme [{$this->active}] and fallback [{$this->fallback}].");
    }

    public function viewExists(string $name, ?string $theme = null): bool
    {
        $relative = str_replace('.', '/', $name).'.blade.php';

        return is_file($this->viewsPath($theme).'/'.$relative);
    }

    /**
     * @return list<string>
     */
    public function viteEntries(?string $theme = null): array
    {
        $themeId = $theme ?? $this->active;
        $manifest = $this->find($themeId);

        if (! $manifest instanceof ThemeManifest) {
            return [];
        }

        $entries = [];

        foreach ($manifest->cssEntries() as $css) {
            $entries[] = 'themes/'.$themeId.'/'.ltrim($css, '/');
        }

        foreach ($manifest->jsEntries() as $js) {
            $entries[] = 'themes/'.$themeId.'/'.ltrim($js, '/');
        }

        return array_values(array_unique($entries));
    }

    public function validate(string $identifier): ThemeCompatibilityResult
    {
        return $this->validator->validate($this->path($identifier), $identifier);
    }

    public function activate(string $identifier): ThemeManifest
    {
        $result = $this->validate($identifier);

        if ($result->failed() || ! $result->manifest instanceof ThemeManifest) {
            throw new InvalidArgumentException(
                'Theme ['.$identifier.'] cannot be activated: '.implode(' ', $result->errors)
            );
        }

        $this->configuration->set('theme', $identifier);
        config(['mgv.theme' => $identifier]);
        $this->active = $identifier;
        $this->registerNamespaces($identifier);
        $this->registered = true;

        Log::info('Storefront theme activated.', ['theme' => $identifier]);

        return $result->manifest;
    }

    public function deactivate(string $identifier): void
    {
        if ($identifier === $this->fallback) {
            throw new InvalidArgumentException('The fallback theme cannot be deactivated.');
        }

        if (! $this->isActive($identifier)) {
            return;
        }

        $this->activate($this->fallback);
    }

    public function isActive(string $identifier): bool
    {
        return $this->active === $identifier;
    }

    private function resolveActive(string $configured): string
    {
        $fallback = $this->fallback;

        if ($configured === '') {
            return $fallback;
        }

        try {
            $result = $this->validate($configured);

            if ($result->compatible) {
                return $configured;
            }

            Log::warning('Configured theme failed compatibility validation; falling back.', [
                'configured' => $configured,
                'errors' => $result->errors,
                'fallback' => $fallback,
            ]);
        } catch (\Throwable $exception) {
            Log::warning('Configured theme could not be validated; falling back.', [
                'configured' => $configured,
                'message' => $exception->getMessage(),
                'fallback' => $fallback,
            ]);
        }

        return $fallback;
    }

    private function registerNamespaces(string $theme): void
    {
        $paths = [];

        if (is_dir($this->viewsPath($theme))) {
            $paths[] = $this->viewsPath($theme);
        }

        if ($theme !== $this->fallback && is_dir($this->viewsPath($this->fallback))) {
            $paths[] = $this->viewsPath($this->fallback);
        }

        if ($paths !== []) {
            ViewFacade::replaceNamespace('theme', $paths);
        }

        foreach (array_unique([$this->componentsPath($theme), $this->componentsPath($this->fallback)]) as $components) {
            if (is_dir($components)) {
                Blade::anonymousComponentPath($components, 'theme');
            }
        }
    }
}
