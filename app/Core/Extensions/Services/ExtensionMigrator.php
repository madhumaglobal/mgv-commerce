<?php

namespace App\Core\Extensions\Services;

use App\Core\Extensions\Data\ExtensionManifest;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Throwable;

class ExtensionMigrator
{
    /**
     * Run extension-owned migrations. Failures are surfaced; core tables are never targeted by convention.
     *
     * @throws Throwable
     */
    public function migrate(ExtensionManifest $manifest): void
    {
        $path = $manifest->absoluteMigrationsPath();

        if (! is_dir($path)) {
            return;
        }

        $exit = Artisan::call('migrate', [
            '--path' => $this->relativePath($path),
            '--force' => true,
            '--no-interaction' => true,
        ]);

        if ($exit !== 0) {
            throw new \RuntimeException(trim(Artisan::output()) ?: 'Migration command failed.');
        }
    }

    /**
     * Best-effort rollback of the latest batch for this path only.
     */
    public function rollback(ExtensionManifest $manifest): void
    {
        $path = $manifest->absoluteMigrationsPath();

        if (! is_dir($path) || File::files($path) === []) {
            return;
        }

        Artisan::call('migrate:rollback', [
            '--path' => $this->relativePath($path),
            '--force' => true,
            '--no-interaction' => true,
            '--step' => 50,
        ]);
    }

    private function relativePath(string $absolute): string
    {
        $base = rtrim(base_path(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $absolute = str_replace('\\', '/', $absolute);
        $baseNormalized = str_replace('\\', '/', $base);

        if (str_starts_with($absolute, $baseNormalized)) {
            return substr($absolute, strlen($baseNormalized));
        }

        return $absolute;
    }
}
