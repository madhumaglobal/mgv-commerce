<?php

namespace App\Modules\Store\Services;

use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Store\Data\StoreSettingsData;
use App\Modules\Store\Models\Store;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class StoreSettingsService implements StoreSettingsContract
{
    /**
     * Bump the version whenever StoreSettingsData gains or loses properties.
     */
    public const CACHE_KEY = 'mgv.store.settings.active.v6';

    public const CACHE_TTL_SECONDS = 3600;

    public function current(): StoreSettingsData
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function () {
            return StoreSettingsData::fromStore($this->currentStore());
        });
    }

    public function currentStore(): Store
    {
        $store = Store::query()->active()->orderBy('created_at')->first();

        if ($store) {
            return $store;
        }

        return $this->bootstrapDefaultStore();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(array $attributes): StoreSettingsData
    {
        return DB::transaction(function () use ($attributes) {
            $store = $this->currentStore()->fresh() ?? $this->currentStore();

            if (array_key_exists('email_settings', $attributes) && is_array($attributes['email_settings'])) {
                $store->setEncryptedEmailSettings($attributes['email_settings']);
                unset($attributes['email_settings']);
            }

            if (isset($attributes['logo']) && $attributes['logo']) {
                $attributes['logo_path'] = $this->storeUpload($attributes['logo'], 'logo', $store->logo_path);
                unset($attributes['logo']);
            }

            if (isset($attributes['favicon']) && $attributes['favicon']) {
                $attributes['favicon_path'] = $this->storeUpload($attributes['favicon'], 'favicon', $store->favicon_path);
                unset($attributes['favicon']);
            }

            if (array_key_exists('remove_logo', $attributes) && $attributes['remove_logo']) {
                $this->deleteUpload($store->logo_path);
                $attributes['logo_path'] = null;
            }
            unset($attributes['remove_logo']);

            if (array_key_exists('remove_favicon', $attributes) && $attributes['remove_favicon']) {
                $this->deleteUpload($store->favicon_path);
                $attributes['favicon_path'] = null;
            }
            unset($attributes['remove_favicon']);

            // v1: keep a single active store. Activating this store deactivates others.
            if (($attributes['is_active'] ?? true) === true) {
                Store::query()->where('id', '!=', $store->id)->update(['is_active' => false]);
                $attributes['is_active'] = true;
            }

            $store->fill($attributes);
            $store->save();

            $this->forgetCache();

            $fresh = $store->fresh();
            $this->syncRuntimeConfig(StoreSettingsData::fromStore($fresh));

            return StoreSettingsData::fromStore($fresh);
        });
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function syncRuntimeConfig(StoreSettingsData $settings): void
    {
        config([
            'mgv.store.name' => $settings->name,
            'mgv.store.email' => $settings->contactEmail,
            'mgv.store.currency' => $settings->currency,
            'mgv.store.currency_symbol' => $settings->currencySymbol,
            'mgv.store.locale' => $settings->locale,
            'mgv.store.timezone' => $settings->timezone,
            'mgv.store.country' => $settings->country,
            'mgv.store.online_pricing' => $settings->usesOnlinePrices(),
            'mgv.store.product_seo' => $settings->showsProductSeo(),
            'mgv.store.product_dimensions' => $settings->showsProductDimensions(),
            'mgv.store.show_prices' => $settings->showsProductPrices(),
            'mgv.store.show_filters' => $settings->showsProductFilters(),
            'mgv.store.shipments_enabled' => $settings->showsShipments(),
        ]);
    }

    public function isMaintenanceMode(): bool
    {
        return (bool) ($this->current()->maintenance['enabled'] ?? false);
    }

    private function bootstrapDefaultStore(): Store
    {
        $existing = Store::query()->where('code', 'default')->first();

        if ($existing) {
            if (! $existing->is_active) {
                $existing->update(['is_active' => true]);
            }

            return $existing->fresh();
        }

        $store = new Store([
            'code' => 'default',
            'is_active' => true,
            'name' => (string) config('mgv.store.name', 'MGV Store'),
            'description' => null,
            'contact_email' => (string) config('mgv.store.email', 'store@example.com'),
            'country' => (string) config('mgv.store.country', 'US'),
            'currency' => (string) config('mgv.store.currency', 'USD'),
            'currency_symbol' => (string) config('mgv.store.currency_symbol', '$'),
            'timezone' => (string) config('mgv.store.timezone', 'UTC'),
            'date_format' => 'Y-m-d',
            'locale' => (string) config('mgv.store.locale', 'en'),
            'tax_settings' => Store::defaultTaxSettings(),
            'order_settings' => Store::defaultOrderSettings(),
            'inventory_settings' => Store::defaultInventorySettings(),
            'customer_settings' => Store::defaultCustomerSettings(),
            'seo_settings' => Store::defaultSeoSettings(),
            'catalog_settings' => Store::defaultCatalogSettings(),
            'social_links' => Store::defaultSocialLinks(),
            'maintenance_settings' => Store::defaultMaintenanceSettings(),
        ]);

        $store->setEncryptedEmailSettings([
            'mail_from_name' => (string) config('mgv.store.name', 'MGV Store'),
            'mail_from_address' => (string) config('mgv.store.email', 'store@example.com'),
        ]);
        $store->save();

        $this->forgetCache();

        return $store;
    }

    private function storeUpload(mixed $file, string $type, ?string $previous): string
    {
        if (! is_object($file) || ! method_exists($file, 'store')) {
            throw new RuntimeException('Invalid upload for store '.$type);
        }

        $path = $file->store('stores/'.$type, 'public');

        $this->deleteUpload($previous);

        return $path;
    }

    private function deleteUpload(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
