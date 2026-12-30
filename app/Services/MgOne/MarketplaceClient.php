<?php

namespace App\Services\MgOne;

use App\Exceptions\MarketplaceException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class MarketplaceClient
{
    public function isConfigured(): bool
    {
        return $this->apiUrl() !== '';
    }

    public function storeUrl(?string $slug = null): string
    {
        $base = rtrim((string) config('mgone.vendor_url'), '/') ?: 'https://madhumaglobal.com';

        return $slug ? $base.'/marketplace/'.rawurlencode($slug) : $base.'/marketplace';
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    public function tryApps(): ?array
    {
        try {
            return $this->apps();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    public function tryThemes(): ?array
    {
        try {
            return $this->themes();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function apps(): array
    {
        return $this->catalog('apps', 'apps');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function themes(): array
    {
        return $this->catalog('themes', 'themes');
    }

    /**
     * @return array<string, mixed>
     */
    public function app(string $slug): array
    {
        $payload = $this->request('GET', '/apps/'.rawurlencode($slug));

        return is_array($payload['app'] ?? null) ? $payload['app'] : $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function theme(string $slug): array
    {
        $payload = $this->request('GET', '/themes/'.rawurlencode($slug));

        return is_array($payload['theme'] ?? null) ? $payload['theme'] : $payload;
    }

    public function downloadUrl(string $kind, string $slug, ?string $licenseKey = null): string
    {
        $path = $kind === 'theme' ? '/themes/' : '/apps/';
        $body = ['slug' => $slug];

        if ($licenseKey !== null && $licenseKey !== '') {
            $body['license_key'] = $licenseKey;
        }

        $payload = $this->request('POST', $path.rawurlencode($slug).'/download', $body);
        $url = $payload['download_url'] ?? $payload['url'] ?? null;

        if (! is_string($url) || $url === '') {
            throw new MarketplaceException('The marketplace did not return a download URL.');
        }

        return $url;
    }

    /**
     * @return array{valid: bool, status: string, message: ?string}
     */
    public function activateLicense(string $licenseKey, string $siteUrl, string $productId): array
    {
        $payload = $this->request('POST', '/licenses/activate', [
            'license_key' => $licenseKey,
            'site_url' => $siteUrl,
            'product_id' => $productId,
        ]);

        if (isset($payload['data']) && is_array($payload['data']) && ! array_key_exists('valid', $payload)) {
            $payload = array_merge($payload, $payload['data']);
        }

        $valid = (bool) ($payload['valid'] ?? (($payload['status'] ?? '') === 'valid'));

        return [
            'valid' => $valid,
            'status' => (string) ($payload['status'] ?? ($valid ? 'valid' : 'invalid')),
            'message' => isset($payload['message']) && is_string($payload['message']) ? $payload['message'] : null,
        ];
    }

    public function storedLicense(string $slug): ?string
    {
        $licenses = $this->licenses();
        $key = $licenses[$slug] ?? null;

        return is_string($key) && $key !== '' ? $key : null;
    }

    public function rememberLicense(string $slug, string $licenseKey): void
    {
        $licenses = $this->licenses();
        $licenses[$slug] = $licenseKey;
        $this->writeLicenses($licenses);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function catalog(string $path, string $key): array
    {
        $payload = $this->request('GET', '/'.$path);
        $items = $payload[$key] ?? $payload['data'] ?? $payload;

        if (! is_array($items)) {
            throw new MarketplaceException('The marketplace returned an unexpected catalog.');
        }

        return array_values(array_filter($items, static fn ($row): bool => is_array($row)));
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    protected function request(string $method, string $path, array $body = []): array
    {
        $base = $this->apiUrl();

        if ($base === '') {
            throw new MarketplaceException('The marketplace URL is not configured.');
        }

        $url = $base.'/'.ltrim($path, '/');
        $separator = str_contains($url, '?') ? '&' : '?';
        $url .= $separator.'product='.rawurlencode((string) config('mgone.product_code', 'mgv-commerce'));

        try {
            $pending = Http::acceptJson()
                ->connectTimeout(3)
                ->timeout((int) config('mgone.timeout', 15))
                ->withHeaders(['User-Agent' => 'MGV-Commerce-Marketplace']);

            $response = $method === 'GET'
                ? $pending->get($url)
                : $pending->post($url, $body);
        } catch (ConnectionException $e) {
            throw new MarketplaceException('The marketplace could not be reached.', 0, $e);
        }

        $decoded = $response->json();

        if ($response->status() >= 400) {
            $message = is_array($decoded)
                ? (string) ($decoded['error']['message'] ?? $decoded['message'] ?? 'The marketplace request failed.')
                : 'The marketplace request failed.';

            throw new MarketplaceException($message);
        }

        if (! is_array($decoded)) {
            throw new MarketplaceException('The marketplace returned an invalid response.');
        }

        return $decoded;
    }

    protected function apiUrl(): string
    {
        return rtrim((string) config('mgone.api_url'), '/');
    }

    /**
     * @return array<string, string>
     */
    protected function licenses(): array
    {
        $path = $this->licensePath();

        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        if (! is_array($decoded)) {
            return [];
        }

        $licenses = [];
        foreach ($decoded as $slug => $key) {
            if (is_string($slug) && is_string($key)) {
                $licenses[$slug] = $key;
            }
        }

        return $licenses;
    }

    /**
     * @param  array<string, string>  $licenses
     */
    protected function writeLicenses(array $licenses): void
    {
        $path = $this->licensePath();
        $directory = dirname($path);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        file_put_contents($path, json_encode($licenses, JSON_THROW_ON_ERROR));
    }

    protected function licensePath(): string
    {
        return storage_path('app/marketplace/licenses.json');
    }
}
