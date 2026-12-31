<?php

namespace App\Core\Media;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class PublicUploads
{
    public const DIRECTORY = 'uploads';

    public static function url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return asset(self::DIRECTORY.'/'.ltrim($path, '/'));
    }

    public static function ensure(bool $relocateLegacyMedia = true): void
    {
        $uploads = public_path(self::DIRECTORY);

        if (! is_dir($uploads)) {
            mkdir($uploads, 0775, true);
        }

        if ($relocateLegacyMedia) {
            self::relocateLegacyMedia();
        }
    }

    public static function relocateLegacyMedia(): void
    {
        $marker = storage_path('app/mgv/public-uploads-relocated');

        if (is_file($marker)) {
            return;
        }

        $legacyRoot = storage_path('app/public');
        $uploadsRoot = public_path(self::DIRECTORY);

        if (! is_dir($uploadsRoot)) {
            mkdir($uploadsRoot, 0775, true);
        }

        if (is_dir($legacyRoot)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($legacyRoot, FilesystemIterator::SKIP_DOTS),
            );

            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->getFilename() === '.gitignore') {
                    continue;
                }

                $relative = ltrim(substr($file->getPathname(), strlen($legacyRoot)), DIRECTORY_SEPARATOR);
                $destination = $uploadsRoot.DIRECTORY_SEPARATOR.$relative;
                $destinationDirectory = dirname($destination);

                if (! is_dir($destinationDirectory)) {
                    mkdir($destinationDirectory, 0775, true);
                }

                if (! is_file($destination)) {
                    copy($file->getPathname(), $destination);
                }
            }
        }

        $markerDirectory = dirname($marker);

        if (! is_dir($markerDirectory)) {
            mkdir($markerDirectory, 0775, true);
        }

        file_put_contents($marker, now()->toIso8601String());
    }
}
