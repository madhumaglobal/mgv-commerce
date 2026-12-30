<?php

namespace App\Services\MgOne;

use App\Core\Extensions\Contracts\ExtensionManagerContract;
use App\Core\Extensions\Services\ExtensionDiscovery;
use App\Core\Extensions\Services\MarketplaceExtensionAutoloader;
use App\Exceptions\MarketplaceException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use ZipArchive;

class MarketplacePackageInstaller
{
    public function __construct(
        private readonly MarketplaceClient $client,
        private readonly ExtensionManagerContract $extensions,
        private readonly ExtensionDiscovery $discovery,
        private readonly MarketplaceExtensionAutoloader $autoloader,
    ) {}

    public function installApp(string $slug, ?string $licenseKey = null): string
    {
        $detail = $this->client->app($slug);
        $key = $this->licenseFor($slug, $detail, $licenseKey);
        $zipPath = $this->download($this->client->downloadUrl('app', $slug, $key));

        try {
            $identifier = $this->extractExtension($zipPath);
            $this->autoloader->register();
            $this->discovery->flush();
            $this->extensions->install($identifier);

            return $identifier;
        } finally {
            @unlink($zipPath);
        }
    }

    public function installTheme(string $slug, ?string $licenseKey = null): string
    {
        $detail = $this->client->theme($slug);
        $key = $this->licenseFor($slug, $detail, $licenseKey);
        $zipPath = $this->download($this->client->downloadUrl('theme', $slug, $key));

        try {
            return $this->extractTheme($zipPath);
        } finally {
            @unlink($zipPath);
        }
    }

    /**
     * @param  array<string, mixed>  $detail
     */
    protected function licenseFor(string $slug, array $detail, ?string $licenseKey): ?string
    {
        $pricing = (string) ($detail['pricing'] ?? 'free');

        if ($pricing !== 'premium') {
            return null;
        }

        $key = $licenseKey ?: $this->client->storedLicense($slug);

        if ($key === null || $key === '') {
            throw new MarketplaceException('Activate a valid license before installing this premium package.');
        }

        $productId = (string) ($detail['product_id'] ?? $slug);
        $result = $this->client->activateLicense($key, (string) config('app.url'), $productId);

        if (! $result['valid']) {
            throw new MarketplaceException($result['message'] ?: 'This license key is not valid.');
        }

        $this->client->rememberLicense($slug, $key);

        return $key;
    }

    protected function download(string $url): string
    {
        $target = tempnam(sys_get_temp_dir(), 'mgvmkt').'.zip';

        try {
            $response = Http::connectTimeout(5)
                ->timeout(60)
                ->get($url);
        } catch (\Throwable $e) {
            throw new MarketplaceException('The marketplace package could not be downloaded.', 0, $e);
        }

        if ($response->failed()) {
            throw new MarketplaceException('The marketplace package download failed.');
        }

        if (file_put_contents($target, $response->body()) === false) {
            throw new MarketplaceException('The marketplace package could not be saved.');
        }

        return $target;
    }

    protected function extractExtension(string $zipPath): string
    {
        $staging = $this->extractToStaging($zipPath);
        $manifestPath = $this->findFile($staging, 'extension.json');

        if ($manifestPath === null) {
            File::deleteDirectory($staging);
            throw new MarketplaceException('The downloaded App package is missing extension.json.');
        }

        $packageDir = dirname($manifestPath);
        $composerFile = $packageDir.'/composer.json';

        if (! is_file($composerFile)) {
            File::deleteDirectory($staging);
            throw new MarketplaceException('The downloaded App package is missing composer.json.');
        }

        $composer = json_decode((string) file_get_contents($composerFile), true);
        $packageName = is_array($composer) ? (string) ($composer['name'] ?? '') : '';

        if (! preg_match('/^[a-z0-9_.-]+\/[a-z0-9_.-]+$/', $packageName)) {
            File::deleteDirectory($staging);
            throw new MarketplaceException('The downloaded App package has an invalid Composer name.');
        }

        [$vendor, $name] = explode('/', $packageName, 2);
        $destination = rtrim((string) config('mgv.extensions.path', base_path('extensions')), '/').'/'.$vendor.'/'.$name;

        if (is_dir($destination)) {
            File::deleteDirectory($destination);
        }

        File::ensureDirectoryExists(dirname($destination));
        File::moveDirectory($packageDir, $destination);
        File::deleteDirectory($staging);

        $manifest = json_decode((string) file_get_contents($destination.'/extension.json'), true);
        $identifier = is_array($manifest) ? (string) ($manifest['id'] ?? $packageName) : $packageName;

        return $identifier;
    }

    protected function extractTheme(string $zipPath): string
    {
        $staging = $this->extractToStaging($zipPath);
        $manifestPath = $this->findFile($staging, 'theme.json');

        if ($manifestPath === null) {
            File::deleteDirectory($staging);
            throw new MarketplaceException('The downloaded theme package is missing theme.json.');
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $id = is_array($manifest) ? (string) ($manifest['id'] ?? basename(dirname($manifestPath))) : '';

        if (! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $id)) {
            File::deleteDirectory($staging);
            throw new MarketplaceException('The downloaded theme package has an invalid theme id.');
        }

        $destination = rtrim((string) config('mgv.themes.path', base_path('themes')), '/').'/'.$id;

        if (is_dir($destination)) {
            File::deleteDirectory($destination);
        }

        File::ensureDirectoryExists(dirname($destination));
        File::moveDirectory(dirname($manifestPath), $destination);
        File::deleteDirectory($staging);

        return $id;
    }

    protected function extractToStaging(string $zipPath): string
    {
        $staging = storage_path('app/marketplace/staging-'.bin2hex(random_bytes(6)));
        File::ensureDirectoryExists($staging);

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            File::deleteDirectory($staging);
            throw new MarketplaceException('The marketplace package is not a valid ZIP file.');
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (! is_string($name) || str_contains($name, '..') || str_starts_with($name, '/') || str_contains($name, '\\')) {
                $zip->close();
                File::deleteDirectory($staging);
                throw new MarketplaceException('The marketplace package contains an unsafe path.');
            }
        }

        $zip->extractTo($staging);
        $zip->close();

        return $staging;
    }

    protected function findFile(string $root, string $filename): ?string
    {
        $direct = $root.'/'.$filename;
        if (is_file($direct)) {
            return $direct;
        }

        foreach (File::directories($root) as $directory) {
            $candidate = $directory.'/'.$filename;
            if (is_file($candidate)) {
                return $candidate;
            }

            foreach (File::directories($directory) as $nested) {
                $nestedCandidate = $nested.'/'.$filename;
                if (is_file($nestedCandidate)) {
                    return $nestedCandidate;
                }
            }
        }

        return null;
    }
}
