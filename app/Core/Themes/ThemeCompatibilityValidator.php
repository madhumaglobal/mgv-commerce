<?php

namespace App\Core\Themes;

use App\Core\Version\ApplicationVersion;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ThemeCompatibilityValidator
{
    /**
     * Patterns that indicate payment/order business logic inside a theme.
     *
     * @var list<string>
     */
    private const FORBIDDEN_SNIPPETS = [
        'App\\Modules\\Orders\\',
        'App\\Modules\\Payments\\',
        'App\\Modules\\Checkout\\Services',
        'PaymentGateway',
        'Illuminate\\Support\\Facades\\DB',
        'Illuminate\\Support\\Facades\\Schema',
        '->charge(',
        '->refund(',
        'Stripe\\',
        'Braintree\\',
    ];

    public function __construct(
        private readonly ApplicationVersion $version,
    ) {}

    public function validate(string $path, ?string $directoryId = null): ThemeCompatibilityResult
    {
        $identifier = $directoryId ?: basename($path);
        $errors = [];
        $warnings = [];
        $manifest = null;

        if (! is_dir($path)) {
            return new ThemeCompatibilityResult($identifier, false, ["Theme directory [{$identifier}] does not exist."]);
        }

        $manifestPath = $path.'/theme.json';

        if (! is_file($manifestPath)) {
            return new ThemeCompatibilityResult($identifier, false, ['Missing theme.json manifest.']);
        }

        $decoded = json_decode((string) file_get_contents($manifestPath), true);

        if (! is_array($decoded)) {
            return new ThemeCompatibilityResult($identifier, false, ['theme.json is not valid JSON.']);
        }

        $manifest = ThemeManifest::fromArray($decoded, $path, $identifier);

        if ($manifest->id === '') {
            $errors[] = 'Theme identifier (id) is required.';
        }

        if ($directoryId !== null && $manifest->id !== '' && $manifest->id !== $directoryId) {
            $errors[] = "Theme id [{$manifest->id}] must match directory name [{$directoryId}].";
        }

        if ($manifest->name === '') {
            $errors[] = 'Theme name is required.';
        }

        if (! isset($decoded['version']) || trim((string) $decoded['version']) === '') {
            $errors[] = 'Theme version is required.';
        }

        if ($manifest->author === '') {
            $warnings[] = 'Theme author is empty.';
        }

        if ($manifest->description === '') {
            $warnings[] = 'Theme description is empty.';
        }

        if (! is_dir($path.'/views')) {
            $errors[] = 'Theme views/ directory is required.';
        }

        if (! $this->coreSatisfies($manifest->minCoreVersion)) {
            $errors[] = sprintf(
                'Theme requires MGV core %s or newer; installed version is %s.',
                $manifest->minCoreVersion,
                $this->version->current()
            );
        }

        $requiredViews = array_values(array_unique(array_merge(
            (array) config('mgv.themes.required_views', []),
            $manifest->requiredViews,
        )));

        $fallbackId = (string) config('mgv.themes.fallback', 'default');
        $fallbackPath = rtrim((string) config('mgv.themes.path', base_path('themes')), DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR.$fallbackId;

        foreach ($requiredViews as $view) {
            $relative = str_replace('.', '/', $view).'.blade.php';
            $inTheme = is_file($path.'/views/'.$relative);
            $inFallback = $manifest->id !== $fallbackId && is_file($fallbackPath.'/views/'.$relative);

            if ($inTheme) {
                continue;
            }

            if ($inFallback) {
                $warnings[] = "Required view [{$view}] is missing in this theme; fallback [{$fallbackId}] will be used.";

                continue;
            }

            $errors[] = "Required view [{$view}] is missing (not found in theme or fallback).";
        }

        $logicErrors = $this->scanForForbiddenLogic($path);
        $errors = array_merge($errors, $logicErrors);

        return new ThemeCompatibilityResult(
            identifier: $manifest->id !== '' ? $manifest->id : $identifier,
            compatible: $errors === [],
            errors: $errors,
            warnings: $warnings,
            manifest: $manifest,
        );
    }

    private function coreSatisfies(string $minimum): bool
    {
        $current = $this->stripStabilitySuffix($this->version->current());
        $required = $this->stripStabilitySuffix($minimum);

        return version_compare($current, $required, '>=');
    }

    private function stripStabilitySuffix(string $version): string
    {
        $normalized = ltrim(trim($version), 'v');

        return (string) preg_replace('/[-+].*$/', '', $normalized);
    }

    /**
     * @return list<string>
     */
    private function scanForForbiddenLogic(string $path): array
    {
        $errors = [];
        $phpFiles = File::allFiles($path);

        foreach ($phpFiles as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            // Blade templates are presentation; still scan for embedded business calls.
            $contents = File::get($file->getPathname());

            foreach (self::FORBIDDEN_SNIPPETS as $snippet) {
                if (Str::contains($contents, $snippet)) {
                    $relative = Str::after($file->getPathname(), $path.'/');
                    $errors[] = "Theme file [{$relative}] contains forbidden business logic marker [{$snippet}].";
                }
            }
        }

        return array_values(array_unique($errors));
    }
}
