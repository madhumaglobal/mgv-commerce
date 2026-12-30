<?php

namespace App\Core\Extensions\Services;

use App\Core\Extensions\Data\ExtensionManifest;
use Illuminate\Support\Facades\File;

/**
 * Extensions are trusted only when present under the configured path repository
 * and autoloadable via Composer (class_exists on the declared provider).
 * Arbitrary uploaded PHP archives are never accepted.
 */
class ExtensionTrustChecker
{
    public function __construct(private readonly string $extensionsPath) {}

    public function isTrusted(ExtensionManifest $manifest): bool
    {
        $realBase = realpath($this->extensionsPath);
        $realPath = realpath($manifest->path);

        if ($realBase === false || $realPath === false) {
            return false;
        }

        if (! str_starts_with($realPath, $realBase.DIRECTORY_SEPARATOR)) {
            return false;
        }

        if (! is_file($realPath.'/extension.json') || ! is_file($realPath.'/composer.json')) {
            return false;
        }

        // Must be a local path package structure: vendor/name
        $relative = ltrim(str_replace($realBase, '', $realPath), DIRECTORY_SEPARATOR);
        $parts = explode(DIRECTORY_SEPARATOR, $relative);
        if (count($parts) !== 2) {
            return false;
        }

        return class_exists($manifest->provider);
    }

    /**
     * Reject any non-manifest PHP drop-in under storage or public uploads.
     */
    public function assertNoUploadInstallAttempt(string $source): void
    {
        $forbidden = [
            storage_path('app/extensions'),
            storage_path('app/public/extensions'),
            public_path('uploads/extensions'),
        ];

        foreach ($forbidden as $path) {
            if (is_dir($path) && File::exists($path.'/'.basename($source))) {
                throw new \InvalidArgumentException(
                    'Installing extensions from uploaded files is not supported. Use Composer path/VCS packages only.',
                );
            }
        }
    }
}
