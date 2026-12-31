<?php

namespace App\Services\MgOne;

use App\Core\Version\ApplicationVersion;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Tells Madhuma Global that this store downloaded an update.
 *
 * Reporting is optional. If Madhuma Global is unreachable, the update still
 * continues from the release archive.
 */
class UpdateDownloadReport
{
    public function __construct(
        private readonly ApplicationVersion $version,
    ) {}

    public function record(string $version): void
    {
        if ($this->shouldSkipNetwork()) {
            return;
        }

        try {
            $this->send($this->payload($version));
        } catch (Throwable) {
            // The store update must not depend on this report.
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $version): array
    {
        $siteUrl = $this->siteUrl();
        $host = parse_url($siteUrl, PHP_URL_HOST);

        $payload = [
            'product_version' => $version,
            'site_url' => $siteUrl !== '' ? $siteUrl.'/' : null,
            'domain' => is_string($host) && $host !== '' ? strtolower($host) : null,
        ];

        $key = $this->storedKey();
        if ($key !== null) {
            $payload['installation_key'] = $key;
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function send(array $payload): void
    {
        $base = rtrim((string) config('mgone.api_url'), '/');
        $productCode = (string) config('mgone.product_code', 'mgv-commerce');

        if ($base === '' || $productCode === '') {
            return;
        }

        Http::acceptJson()
            ->asJson()
            ->connectTimeout(2)
            ->timeout(3)
            ->withUserAgent('MGV-Commerce/'.$this->version->current())
            ->post($base.'/products/'.rawurlencode($productCode).'/public/downloads', $payload);
    }

    private function siteUrl(): string
    {
        if (! app()->runningInConsole() && request()->getHost() !== '') {
            return rtrim(request()->root(), '/');
        }

        return rtrim((string) config('app.url'), '/');
    }

    private function storedKey(): ?string
    {
        $path = (string) config('mgone.installation_store_path', storage_path('app/mgv/installation.json'));

        if (! is_file($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        $key = is_array($decoded) ? ($decoded['installation_key'] ?? null) : null;

        return is_string($key) && $key !== '' ? $key : null;
    }

    private function shouldSkipNetwork(): bool
    {
        return app()->runningUnitTests() && ! config('mgone.phone_home_in_tests');
    }
}
