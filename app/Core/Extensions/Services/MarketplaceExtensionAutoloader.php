<?php

namespace App\Core\Extensions\Services;

class MarketplaceExtensionAutoloader
{
    public function register(?string $extensionsPath = null): void
    {
        $root = $extensionsPath ?: (string) config('mgv.extensions.path', base_path('extensions'));

        if (! is_dir($root)) {
            return;
        }

        foreach (glob($root.'/*/*/composer.json') ?: [] as $composerFile) {
            $this->registerPackage((string) $composerFile);
        }
    }

    public function registerPackage(string $composerFile): void
    {
        $decoded = json_decode((string) file_get_contents($composerFile), true);
        $prefixes = $decoded['autoload']['psr-4'] ?? null;

        if (! is_array($prefixes)) {
            return;
        }

        $packageDir = dirname($composerFile);

        foreach ($prefixes as $prefix => $relative) {
            if (! is_string($prefix) || ! is_string($relative)) {
                continue;
            }

            $directory = rtrim($packageDir.'/'.trim($relative, '/'), '/').'/';
            $normalizedPrefix = rtrim($prefix, '\\').'\\';

            spl_autoload_register(static function (string $class) use ($normalizedPrefix, $directory): void {
                if (! str_starts_with($class, $normalizedPrefix)) {
                    return;
                }

                $relativeClass = substr($class, strlen($normalizedPrefix));
                $file = $directory.str_replace('\\', '/', $relativeClass).'.php';

                if (is_file($file)) {
                    require_once $file;
                }
            });
        }
    }
}
