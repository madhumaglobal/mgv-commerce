<?php

namespace App\Modules\Store\Data;

use App\Core\Media\PublicUploads;
use App\Core\Themes\StoreAppearance;
use App\Modules\Store\Enums\StoreType;
use App\Modules\Store\Models\Store;

final class StoreSettingsData
{
    /**
     * @param  array<string, mixed>  $tax
     * @param  array<string, mixed>  $orders
     * @param  array<string, mixed>  $inventory
     * @param  array<string, mixed>  $customers
     * @param  array<string, mixed>  $seo
     * @param  array<string, mixed>  $catalog
     * @param  array<string, mixed>  $social
     * @param  array<string, mixed>  $email  Password never included in public payloads
     * @param  array<string, mixed>  $maintenance
     * @param  array{hidden: list<string>, order: list<string>}|null  $adminMenu  Null uses the store type's default menu
     * @param  array<string, mixed>  $appearance
     * @param  array<string, list<array{id: string, type: string, target: string, label: string, visible: bool, new_tab: bool}>>|null  $storefrontMenus
     */
    public function __construct(
        public readonly string $id,
        public readonly string $code,
        public readonly bool $isActive,
        public readonly string $name,
        public readonly ?string $description,
        public readonly ?string $logoPath,
        public readonly ?string $faviconPath,
        public readonly string $contactEmail,
        public readonly ?string $contactPhone,
        public readonly ?string $addressLine1,
        public readonly ?string $addressLine2,
        public readonly ?string $city,
        public readonly ?string $state,
        public readonly ?string $postalCode,
        public readonly string $country,
        public readonly string $currency,
        public readonly string $currencySymbol,
        public readonly string $timezone,
        public readonly string $dateFormat,
        public readonly string $locale,
        public readonly array $tax,
        public readonly array $orders,
        public readonly array $inventory,
        public readonly array $customers,
        public readonly array $seo,
        public readonly array $catalog,
        public readonly array $social,
        public readonly array $email,
        public readonly array $maintenance,
        public readonly string $storeType = StoreType::Both->value,
        public readonly bool $onlinePricing = true,
        public readonly ?array $adminMenu = null,
        public readonly array $appearance = [],
        public readonly ?array $storefrontMenus = null,
    ) {}

    public function type(): StoreType
    {
        return StoreType::from($this->storeType);
    }

    public function sellsOnline(): bool
    {
        return $this->type()->sellsOnline();
    }

    public function usesOnlinePrices(): bool
    {
        return $this->onlinePricing && $this->sellsOnline();
    }

    public function showsProductSeo(): bool
    {
        return (bool) ($this->catalog['product_seo'] ?? true);
    }

    public function showsProductDimensions(): bool
    {
        return (bool) ($this->catalog['product_dimensions'] ?? true);
    }

    public function showsProductPrices(): bool
    {
        return (bool) ($this->catalog['show_prices'] ?? true);
    }

    public function showsProductFilters(): bool
    {
        return (bool) ($this->catalog['show_filters'] ?? true);
    }

    public function showsShipments(): bool
    {
        return (bool) ($this->orders['shipments_enabled'] ?? true);
    }

    public function allowsCustomerLogin(): bool
    {
        return (bool) ($this->customers['login_enabled'] ?? true);
    }

    public function allowsCustomerRegistration(): bool
    {
        return $this->allowsCustomerLogin() && (bool) ($this->customers['registration_enabled'] ?? true);
    }

    public static function fromStore(Store $store): self
    {
        $email = $store->decryptedEmailSettings();
        unset($email['mail_password']);

        if ($store->hasMailPassword()) {
            $email['mail_password_set'] = true;
        }

        return new self(
            id: (string) $store->id,
            code: $store->code,
            isActive: (bool) $store->is_active,
            name: $store->name,
            description: $store->description,
            logoPath: $store->logo_path,
            faviconPath: $store->favicon_path,
            contactEmail: $store->contact_email,
            contactPhone: $store->contact_phone,
            addressLine1: $store->address_line1,
            addressLine2: $store->address_line2,
            city: $store->city,
            state: $store->state,
            postalCode: $store->postal_code,
            country: $store->country,
            currency: $store->currency,
            currencySymbol: $store->currency_symbol,
            timezone: $store->timezone,
            dateFormat: $store->date_format,
            locale: $store->locale,
            tax: $store->tax_settings ?? Store::defaultTaxSettings(),
            orders: array_merge(Store::defaultOrderSettings(), $store->order_settings ?? []),
            inventory: $store->inventory_settings ?? Store::defaultInventorySettings(),
            customers: $store->customer_settings ?? Store::defaultCustomerSettings(),
            seo: $store->seo_settings ?? Store::defaultSeoSettings(),
            catalog: array_merge(Store::defaultCatalogSettings(), $store->catalog_settings ?? []),
            social: $store->social_links ?? Store::defaultSocialLinks(),
            email: $email,
            maintenance: $store->maintenance_settings ?? Store::defaultMaintenanceSettings(),
            storeType: ($store->store_type ?? StoreType::Both)->value,
            onlinePricing: $store->online_pricing ?? true,
            adminMenu: $store->admin_menu,
            appearance: StoreAppearance::normalize($store->appearance_settings),
            storefrontMenus: $store->storefront_menus,
        );
    }

    /**
     * Safe array for views / APIs (no secrets).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'is_active' => $this->isActive,
            'name' => $this->name,
            'description' => $this->description,
            'logo_path' => $this->logoPath,
            'favicon_path' => $this->faviconPath,
            'logo_url' => PublicUploads::url($this->logoPath),
            'favicon_url' => PublicUploads::url($this->faviconPath),
            'contact_email' => $this->contactEmail,
            'contact_phone' => $this->contactPhone,
            'address_line1' => $this->addressLine1,
            'address_line2' => $this->addressLine2,
            'city' => $this->city,
            'state' => $this->state,
            'postal_code' => $this->postalCode,
            'country' => $this->country,
            'currency' => $this->currency,
            'currency_symbol' => $this->currencySymbol,
            'timezone' => $this->timezone,
            'date_format' => $this->dateFormat,
            'locale' => $this->locale,
            'tax' => $this->tax,
            'orders' => $this->orders,
            'inventory' => $this->inventory,
            'customers' => $this->customers,
            'seo' => $this->seo,
            'catalog' => $this->catalog,
            'social' => $this->social,
            'email' => $this->email,
            'maintenance' => $this->maintenance,
            'store_type' => $this->storeType,
            'online_pricing' => $this->onlinePricing,
            'admin_menu' => $this->adminMenu,
            'appearance' => $this->appearance,
            'storefront_menus' => $this->storefrontMenus,
        ];
    }
}
