<?php

namespace App\Core\Extensions\Services;

use App\Core\Extensions\Data\ExtensionManifest;
use App\Core\Extensions\Enums\ExtensionType;
use App\Core\Extensions\Exceptions\ExtensionException;
use Illuminate\Support\Facades\File;

class ExtensionManifestValidator
{
    public function parse(string $manifestPath, string $packagePath): ExtensionManifest
    {
        if (! is_file($manifestPath)) {
            throw ExtensionException::invalidManifest($manifestPath, 'extension.json is missing.');
        }

        try {
            /** @var array<string, mixed> $data */
            $data = json_decode((string) File::get($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw ExtensionException::invalidManifest($manifestPath, $exception->getMessage());
        }

        $id = (string) ($data['id'] ?? '');
        if ($id === '' || ! preg_match('/^[a-z0-9][a-z0-9._-]*\/[a-z0-9][a-z0-9._-]*$/', $id)) {
            throw ExtensionException::invalidManifest($manifestPath, 'id must be a composer-style vendor/package slug.');
        }

        $type = (string) ($data['type'] ?? '');
        if ($type === '' || ExtensionType::tryFrom($type) === null) {
            throw ExtensionException::invalidManifest(
                $manifestPath,
                'type must be one of: '.implode(', ', ExtensionType::values()).'.',
            );
        }

        $provider = (string) ($data['provider'] ?? '');
        if ($provider === '' || ! str_contains($provider, '\\')) {
            throw ExtensionException::invalidManifest($manifestPath, 'provider must be a fully-qualified class name.');
        }

        $packageName = $id;
        $composerPath = $packagePath.'/composer.json';
        if (is_file($composerPath)) {
            try {
                /** @var array<string, mixed> $composer */
                $composer = json_decode((string) File::get($composerPath), true, 512, JSON_THROW_ON_ERROR);
                if (! empty($composer['name']) && is_string($composer['name'])) {
                    $packageName = $composer['name'];
                }
                if (($composer['type'] ?? null) !== 'mgv-extension') {
                    throw ExtensionException::invalidManifest(
                        $composerPath,
                        'composer.json type must be "mgv-extension".',
                    );
                }
            } catch (\JsonException $exception) {
                throw ExtensionException::invalidManifest($composerPath, $exception->getMessage());
            }
        }

        return ExtensionManifest::fromArray($data, $packagePath, $packageName);
    }
}
