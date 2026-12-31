<?php

namespace App\Services\MgOne;

use App\Core\Version\ApplicationVersion;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Tells Madhuma Global that this MGV Commerce store is active.
 *
 * The report is optional for running the store. A failed check-in is cached
 * for an hour so a down vendor site does not slow the admin panel. The
 * installation key stays in storage, which an update does not replace.
 */
class InstallationReport
{
    public const CACHE_KEY = 'mgv.install_report';

    public const CACHE_TTL = 86400;

    public const FAILURE_TTL = 3600;

    public function __construct(
        private readonly ApplicationVersion $version,
    ) {}

    public function report(): void
    {
        if ($this->shouldSkipNetwork()) {
            return;
        }

        if (Cache::get(self::CACHE_KEY) !== null) {
            return;
        }

        $lock = Cache::lock(self::CACHE_KEY.'.lock', 10);

        try {
            $lock->block(5);

            if (Cache::get(self::CACHE_KEY) !== null) {
                return;
            }

            $result = $this->send($this->payload());

            if (! is_array($result)) {
                Cache::put(self::CACHE_KEY, ['ok' => false], self::FAILURE_TTL);

                return;
            }

            $key = $result['installation_key'] ?? null;
            if (is_string($key) && $key !== '') {
                $this->storeKey($key);
            }

            Cache::put(self::CACHE_KEY, ['ok' => true], self::CACHE_TTL);
        } catch (Throwable) {
            Cache::put(self::CACHE_KEY, ['ok' => false], self::FAILURE_TTL);
        } finally {
            $lock->release();
        }
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $siteUrl = $this->siteUrl();
        $host = parse_url($siteUrl, PHP_URL_HOST);

        $payload = [
            'site_url' => $siteUrl !== '' ? $siteUrl.'/' : null,
            'domain' => is_string($host) && $host !== '' ? strtolower($host) : null,
            'product_version' => $this->version->current(),
            'update_channel' => 'stable',
            'license_status' => 'none',
        ];

        $key = $this->storedKey();
        if ($key !== null) {
            $payload['installation_key'] = $key;
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private function send(array $payload): ?array
    {
        $base = rtrim((string) config('mgone.api_url'), '/');
        $productCode = (string) config('mgone.product_code', 'mgv-commerce');

        if ($base === '' || $productCode === '') {
            return null;
        }

        $response = Http::acceptJson()
            ->asJson()
            ->connectTimeout(2)
            ->timeout(3)
            ->withUserAgent('MGV-Commerce/'.$this->version->current())
            ->post($base.'/products/'.rawurlencode($productCode).'/public/installations/check-in', $payload);

        if (! in_array($response->status(), [200, 201], true)) {
            return null;
        }

        $data = $response->json('data');

        return is_array($data) ? $data : null;
    }

    private function siteUrl(): string
    {
        if (! app()->runningInConsole() && request()->getHost() !== '') {
            return rtrim(request()->root(), '/');
        }

        return rtrim((string) config('app.url'), '/');
    }

    private function storePath(): string
    {
        return (string) config('mgone.installation_store_path', storage_path('app/mgv/installation.json'));
    }

    private function storedKey(): ?string
    {
        $path = $this->storePath();

        if (! is_file($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        $key = is_array($decoded) ? ($decoded['installation_key'] ?? null) : null;

        return is_string($key) && $key !== '' ? $key : null;
    }

    private function storeKey(string $key): void
    {
        $path = $this->storePath();
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode(['installation_key' => $key], JSON_UNESCAPED_SLASHES));
    }

    private function shouldSkipNetwork(): bool
    {
        return app()->runningUnitTests() && ! config('mgone.phone_home_in_tests');
    }
}
