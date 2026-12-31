<?php

namespace App\Services\MgOne;

use App\Core\Version\ApplicationVersion;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Tells an admin when a newer MGV Commerce release has been published.
 *
 * Madhuma Global is the source of truth. The result is cached for a day,
 * including "nothing newer" and "Madhuma Global could not be reached", so an
 * admin page does not call out on every request. The store keeps running if
 * the vendor site is down. The product page URL is built here; a URL in the
 * response is never shown.
 */
class UpdateCheck
{
    public const CACHE_KEY = 'mgv.release_check';

    public const CACHE_TTL = 86400;

    public function __construct(
        private readonly ApplicationVersion $version,
        private readonly VendorOfferCatalog $offers,
    ) {}

    /**
     * @return array{version: string, url: string, notes: string}|null
     */
    public function available(): ?array
    {
        return $this->lookup();
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array{version: string, url: string, notes: string}|null
     */
    private function lookup(): ?array
    {
        if ($this->shouldSkipNetwork()) {
            return null;
        }

        $cached = Cache::get(self::CACHE_KEY);

        if (is_array($cached) && array_key_exists('update', $cached)) {
            return $cached['update'] === null ? null : $this->notice($cached['update']);
        }

        try {
            $release = $this->fetchLatestRelease();
        } catch (Throwable) {
            $release = null;
        }

        $update = is_array($release) ? $this->noticeFromRelease($release) : null;
        Cache::put(self::CACHE_KEY, ['update' => $update], self::CACHE_TTL);

        return $update;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchLatestRelease(): ?array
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
            ->post($base.'/products/'.rawurlencode($productCode).'/public/updates/check', [
                'current_version' => $this->version->current(),
                'channel' => 'stable',
            ]);

        if ($response->status() !== 200) {
            return null;
        }

        $data = $response->json('data');

        return is_array($data) ? $data : null;
    }

    /**
     * @param  array<string, mixed>  $release
     * @return array{version: string, url: string, notes: string}|null
     */
    private function noticeFromRelease(array $release): ?array
    {
        $latest = is_array($release['latest_release'] ?? null) ? $release['latest_release'] : [];
        $version = $this->normalizeVersion($release['latest_version'] ?? ($latest['version'] ?? ($release['version'] ?? null)));

        if ($version === null || version_compare($this->installedVersion(), $version, '>=')) {
            return null;
        }

        $notes = $latest['changelog'] ?? ($release['changelog'] ?? ($release['notes'] ?? ''));

        return [
            'version' => $version,
            'url' => $this->productPageUrl(),
            'notes' => $this->plainNotes($notes),
        ];
    }

    /**
     * @return array{version: string, url: string, notes: string}|null
     */
    private function notice(mixed $cached): ?array
    {
        if (! is_array($cached)) {
            return null;
        }

        $version = $this->normalizeVersion($cached['version'] ?? null);
        $url = $cached['url'] ?? null;

        if ($version === null || $url !== $this->productPageUrl()) {
            return null;
        }

        if (version_compare($this->installedVersion(), $version, '>=')) {
            return null;
        }

        return [
            'version' => $version,
            'url' => $url,
            'notes' => $this->plainNotes($cached['notes'] ?? ''),
        ];
    }

    private function plainNotes(mixed $body): string
    {
        if (! is_string($body)) {
            return '';
        }

        $withoutCode = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $body) ?? '';
        $notes = strip_tags($withoutCode);
        $notes = preg_replace('#https?://(?:www\.)?github\.com/\S+#i', '', $notes) ?? '';
        $notes = preg_replace('/\bGitHub\b/i', '', $notes) ?? '';
        $notes = trim(preg_replace('/\s+/u', ' ', $notes) ?? '');
        $notes = preg_replace('/(?:\s+\b(?:see|on|at|via)\b)+\s*\.?\s*$/i', '', $notes) ?? '';
        $notes = trim($notes);

        if ($notes === '') {
            return '';
        }

        return mb_substr($notes, 0, 2000);
    }

    private function productPageUrl(): string
    {
        return $this->offers->vendor()['product_url'];
    }

    private function installedVersion(): string
    {
        return $this->version->current();
    }

    private function normalizeVersion(mixed $tag): ?string
    {
        if (! is_string($tag)) {
            return null;
        }

        $version = preg_replace('/^[vV]/', '', trim($tag)) ?? '';

        if (! preg_match('/^\d+\.\d+\.\d+(?:[-.][0-9A-Za-z.]+)?$/', $version)) {
            return null;
        }

        return $version;
    }

    private function shouldSkipNetwork(): bool
    {
        return app()->runningUnitTests() && ! config('mgone.phone_home_in_tests');
    }
}
