<?php

namespace App\Services\MgOne;

use App\Models\SiteProLicense;
use Illuminate\Support\Carbon;

/**
 * Site-level Pro license. The free MGV Commerce core stays available either way.
 */
class ProductProLicense
{
    public function __construct(
        protected ProductProClient $client,
    ) {}

    public function isPro(): bool
    {
        $record = $this->record();

        if ($record === null || ! filled($record->license_key)) {
            return false;
        }

        $this->refreshIfStale($record);
        $record->refresh();

        if ($record->status !== 'valid') {
            return false;
        }

        if ($record->expires_at !== null && $record->expires_at->isPast()) {
            return false;
        }

        return filled($record->license_key);
    }

    public function prefix(): string
    {
        return (string) ($this->record()?->prefix ?? '');
    }

    public function expiresAt(): ?string
    {
        return $this->record()?->expires_at?->toIso8601String();
    }

    /**
     * @throws ProductProException
     */
    public function activate(string $licenseKey, string $siteUrl): void
    {
        $licenseKey = trim($licenseKey);

        if ($licenseKey === '') {
            throw new ProductProException('Enter the Pro license key from your account.');
        }

        $result = $this->client->validate($licenseKey, $siteUrl);

        if (! $result['valid']) {
            throw new ProductProException('That Pro license is not valid for MGV Commerce.');
        }

        $record = $this->record() ?? new SiteProLicense(['product_code' => $this->productCode()]);
        $record->fill([
            'product_code' => $this->productCode(),
            'license_key' => $licenseKey,
            'status' => 'valid',
            'expires_at' => $result['expires_at'] ? Carbon::parse($result['expires_at']) : null,
            'checked_at' => time(),
            'prefix' => substr($licenseKey, 0, 12),
        ]);
        $record->save();
    }

    public function clear(): void
    {
        $this->record()?->delete();
    }

    protected function refreshIfStale(SiteProLicense $record): void
    {
        $checked = (int) ($record->checked_at ?? 0);
        $ttl = (int) config('mgone.validate_cache_seconds', 86400);

        if ($checked > 0 && (time() - $checked) < $ttl) {
            return;
        }

        $key = (string) $record->license_key;

        if ($key === '') {
            return;
        }

        try {
            $result = $this->client->validate($key, (string) config('app.url'));

            $record->fill([
                'status' => $result['valid'] ? 'valid' : 'invalid',
                'expires_at' => $result['expires_at'] ? Carbon::parse($result['expires_at']) : null,
                'checked_at' => time(),
            ]);
            $record->save();
        } catch (ProductProException) {
            $grace = (int) config('mgone.offline_grace_seconds', 604800);

            if ($checked > 0 && (time() - $checked) > $grace) {
                $record->update(['status' => 'invalid']);
            }
        }
    }

    protected function record(): ?SiteProLicense
    {
        return SiteProLicense::query()->where('product_code', $this->productCode())->first();
    }

    protected function productCode(): string
    {
        return (string) config('mgone.product_code', 'mgv-commerce');
    }
}
