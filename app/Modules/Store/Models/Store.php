<?php

namespace App\Modules\Store\Models;

use App\Modules\Store\Enums\StoreType;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Store extends Model
{
    use HasUlids;

    protected $fillable = [
        'code',
        'is_active',
        'name',
        'description',
        'logo_path',
        'favicon_path',
        'contact_email',
        'contact_phone',
        'address_line1',
        'address_line2',
        'city',
        'state',
        'postal_code',
        'country',
        'currency',
        'currency_symbol',
        'timezone',
        'date_format',
        'locale',
        'tax_settings',
        'order_settings',
        'inventory_settings',
        'customer_settings',
        'seo_settings',
        'catalog_settings',
        'social_links',
        'email_settings',
        'maintenance_settings',
        'store_type',
        'online_pricing',
        'admin_menu',
        'appearance_settings',
        'storefront_menus',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'tax_settings' => 'array',
            'order_settings' => 'array',
            'inventory_settings' => 'array',
            'customer_settings' => 'array',
            'seo_settings' => 'array',
            'catalog_settings' => 'array',
            'social_links' => 'array',
            'maintenance_settings' => 'array',
            'store_type' => StoreType::class,
            'online_pricing' => 'boolean',
            'admin_menu' => 'array',
            'appearance_settings' => 'array',
            'storefront_menus' => 'array',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * @return array<string, mixed>
     */
    public function decryptedEmailSettings(): array
    {
        if (! filled($this->attributes['email_settings'] ?? null)) {
            return self::defaultEmailSettings();
        }

        try {
            $decoded = json_decode(Crypt::decryptString($this->attributes['email_settings']), true);

            return is_array($decoded)
                ? array_merge(self::defaultEmailSettings(), $decoded)
                : self::defaultEmailSettings();
        } catch (\Throwable) {
            return self::defaultEmailSettings();
        }
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    public function setEncryptedEmailSettings(array $settings): void
    {
        $current = $this->decryptedEmailSettings();

        if (! array_key_exists('mail_password', $settings) || $settings['mail_password'] === null || $settings['mail_password'] === '') {
            $settings['mail_password'] = $current['mail_password'] ?? null;
        }

        $merged = array_merge($current, $settings);
        $this->attributes['email_settings'] = Crypt::encryptString(json_encode($merged));
    }

    public function hasMailPassword(): bool
    {
        $password = $this->decryptedEmailSettings()['mail_password'] ?? null;

        return filled($password);
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultTaxSettings(): array
    {
        return [
            'tax_enabled' => false,
            'prices_include_tax' => false,
            'default_tax_rate' => 0,
            'tax_label' => 'Tax',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultOrderSettings(): array
    {
        return [
            'guest_checkout' => true,
            'minimum_order_amount' => 0,
            'order_number_prefix' => 'MGV-',
            'order_number_format' => '{prefix}{ymd}-{rand}',
            'order_number_random_length' => 6,
            'order_number_sequence_padding' => 4,
            'invoice_number_prefix' => 'INV-',
            'invoice_number_format' => '{prefix}{ymd}-{rand}',
            'auto_confirm_orders' => false,
            'allow_reorder' => true,
            'allow_cod' => true,
            'allow_card' => true,
            'allow_razorpay' => true,
            'allow_stripe' => true,
            'shipments_enabled' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultInventorySettings(): array
    {
        return [
            'track_inventory' => true,
            'allow_backorders' => false,
            'low_stock_threshold' => 5,
            'hide_out_of_stock' => false,
            'stock_reduction_policy' => 'on_place',
            'stock_restoration_policy' => 'on_cancel_or_refund',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultCustomerSettings(): array
    {
        return [
            'login_enabled' => true,
            'registration_enabled' => true,
            'require_email_verification' => true,
            'allow_guest_accounts' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultSeoSettings(): array
    {
        return [
            'meta_title' => '',
            'meta_description' => '',
            'meta_keywords' => '',
        ];
    }

    /**
     * @return array<string, bool>
     */
    public static function defaultCatalogSettings(): array
    {
        return [
            'product_seo' => true,
            'product_dimensions' => true,
            'show_prices' => true,
            'show_filters' => true,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function defaultSocialLinks(): array
    {
        return [
            'facebook' => '',
            'instagram' => '',
            'twitter' => '',
            'youtube' => '',
            'linkedin' => '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultEmailSettings(): array
    {
        return [
            'mail_from_name' => '',
            'mail_from_address' => '',
            'mail_host' => '',
            'mail_port' => 587,
            'mail_username' => '',
            'mail_password' => null,
            'mail_encryption' => 'tls',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultMaintenanceSettings(): array
    {
        return [
            'enabled' => false,
            'message' => 'We are performing scheduled maintenance. Please check back soon.',
            'allow_admin_access' => true,
        ];
    }
}
