<?php

namespace App\Modules\Store\Http\Requests;

use App\Core\Admin\Support\AdminNavigation;
use App\Modules\Store\Enums\StoreType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStoreSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->can('store.settings.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->route('section')) {
            'general' => $this->generalRules(),
            'type' => $this->typeRules(),
            'menu' => $this->menuRules(),
            'contact' => $this->contactRules(),
            'localization' => $this->localizationRules(),
            'tax' => $this->taxRules(),
            'orders' => $this->orderRules(),
            'inventory' => $this->inventoryRules(),
            'catalog' => $this->catalogRules(),
            'customers' => $this->customerRules(),
            'seo' => $this->seoRules(),
            'social' => $this->socialRules(),
            'email' => $this->emailRules(),
            'maintenance' => $this->maintenanceRules(),
            default => [],
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $validated = $this->validated();

        return match ($this->route('section')) {
            'general' => [
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'logo' => $this->file('logo'),
                'favicon' => $this->file('favicon'),
                'remove_logo' => (bool) ($validated['remove_logo'] ?? false),
                'remove_favicon' => (bool) ($validated['remove_favicon'] ?? false),
            ],
            'type' => [
                'store_type' => $validated['store_type'],
                'online_pricing' => (bool) ($validated['online_pricing'] ?? false),
                'admin_menu' => ($validated['use_default_menu'] ?? false) ? null : app(AdminNavigation::class)->menu(),
            ],
            'menu' => [
                'admin_menu' => ($validated['reset'] ?? false) ? null : [
                    'hidden' => array_values(array_diff(
                        app(AdminNavigation::class)->keys(),
                        AdminNavigation::LOCKED,
                        $validated['visible'] ?? [],
                    )),
                    'order' => array_values($validated['order']),
                ],
            ],
            'contact' => [
                'contact_email' => $validated['contact_email'],
                'contact_phone' => $validated['contact_phone'] ?? null,
                'address_line1' => $validated['address_line1'] ?? null,
                'address_line2' => $validated['address_line2'] ?? null,
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'] ?? null,
                'postal_code' => $validated['postal_code'] ?? null,
                'country' => strtoupper($validated['country']),
            ],
            'localization' => [
                'currency' => strtoupper($validated['currency']),
                'currency_symbol' => $validated['currency_symbol'],
                'timezone' => $validated['timezone'],
                'date_format' => $validated['date_format'],
                'locale' => $validated['locale'],
            ],
            'tax' => [
                'tax_settings' => [
                    'tax_enabled' => (bool) ($validated['tax_enabled'] ?? false),
                    'prices_include_tax' => (bool) ($validated['prices_include_tax'] ?? false),
                    'default_tax_rate' => (float) $validated['default_tax_rate'],
                    'tax_label' => $validated['tax_label'],
                ],
            ],
            'orders' => [
                'order_settings' => [
                    'guest_checkout' => (bool) ($validated['guest_checkout'] ?? false),
                    'minimum_order_amount' => (float) $validated['minimum_order_amount'],
                    'order_number_prefix' => $validated['order_number_prefix'],
                    'order_number_format' => $validated['order_number_format'] ?? '{prefix}{ymd}-{rand}',
                    'invoice_number_prefix' => $validated['invoice_number_prefix'] ?? 'INV-',
                    'invoice_number_format' => $validated['invoice_number_format'] ?? '{prefix}{ymd}-{rand}',
                    'auto_confirm_orders' => (bool) ($validated['auto_confirm_orders'] ?? false),
                    'allow_reorder' => (bool) ($validated['allow_reorder'] ?? false),
                    'allow_cod' => (bool) ($validated['allow_cod'] ?? false),
                    'allow_card' => (bool) ($validated['allow_card'] ?? false),
                    'allow_razorpay' => (bool) ($validated['allow_razorpay'] ?? false),
                    'allow_stripe' => (bool) ($validated['allow_stripe'] ?? false),
                    'shipments_enabled' => (bool) ($validated['shipments_enabled'] ?? false),
                ],
            ],
            'inventory' => [
                'inventory_settings' => [
                    'track_inventory' => (bool) ($validated['track_inventory'] ?? false),
                    'allow_backorders' => (bool) ($validated['allow_backorders'] ?? false),
                    'low_stock_threshold' => (int) $validated['low_stock_threshold'],
                    'hide_out_of_stock' => (bool) ($validated['hide_out_of_stock'] ?? false),
                    'stock_reduction_policy' => (string) $validated['stock_reduction_policy'],
                    'stock_restoration_policy' => (string) $validated['stock_restoration_policy'],
                ],
            ],
            'catalog' => [
                'catalog_settings' => [
                    'product_seo' => (bool) ($validated['product_seo'] ?? false),
                    'product_dimensions' => (bool) ($validated['product_dimensions'] ?? false),
                    'show_prices' => (bool) ($validated['show_prices'] ?? false),
                    'show_filters' => (bool) ($validated['show_filters'] ?? false),
                ],
            ],
            'customers' => [
                'customer_settings' => [
                    'login_enabled' => (bool) ($validated['login_enabled'] ?? false),
                    'registration_enabled' => (bool) ($validated['registration_enabled'] ?? false),
                    'require_email_verification' => (bool) ($validated['require_email_verification'] ?? false),
                    'allow_guest_accounts' => (bool) ($validated['allow_guest_accounts'] ?? false),
                ],
            ],
            'seo' => [
                'seo_settings' => [
                    'meta_title' => $validated['meta_title'] ?? '',
                    'meta_description' => $validated['meta_description'] ?? '',
                    'meta_keywords' => $validated['meta_keywords'] ?? '',
                ],
            ],
            'social' => [
                'social_links' => [
                    'facebook' => $validated['facebook'] ?? '',
                    'instagram' => $validated['instagram'] ?? '',
                    'twitter' => $validated['twitter'] ?? '',
                    'youtube' => $validated['youtube'] ?? '',
                    'linkedin' => $validated['linkedin'] ?? '',
                ],
            ],
            'email' => [
                'email_settings' => [
                    'mail_from_name' => $validated['mail_from_name'] ?? '',
                    'mail_from_address' => $validated['mail_from_address'] ?? '',
                    'mail_host' => $validated['mail_host'] ?? '',
                    'mail_port' => (int) ($validated['mail_port'] ?? 587),
                    'mail_username' => $validated['mail_username'] ?? '',
                    'mail_password' => filled($validated['mail_password'] ?? null) ? $validated['mail_password'] : null,
                    'mail_encryption' => $validated['mail_encryption'] ?? 'tls',
                ],
            ],
            'maintenance' => [
                'maintenance_settings' => [
                    'enabled' => (bool) ($validated['enabled'] ?? false),
                    'message' => $validated['message'],
                    'allow_admin_access' => (bool) ($validated['allow_admin_access'] ?? false),
                ],
            ],
            default => [],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function generalRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'favicon' => ['nullable', 'image', 'max:512'],
            'remove_logo' => ['sometimes', 'boolean'],
            'remove_favicon' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function typeRules(): array
    {
        return [
            'store_type' => ['required', Rule::enum(StoreType::class)],
            'online_pricing' => ['sometimes', 'boolean'],
            'use_default_menu' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function menuRules(): array
    {
        $keys = app(AdminNavigation::class)->keys();

        return [
            'reset' => ['sometimes', 'boolean'],
            'visible' => ['nullable', 'array'],
            'visible.*' => ['string', Rule::in($keys)],
            'order' => ['required_without:reset', 'array'],
            'order.*' => ['string', 'distinct', Rule::in($keys)],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function contactRules(): array
    {
        return [
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'address_line1' => ['nullable', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:32'],
            'country' => ['required', 'string', 'size:2'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function localizationRules(): array
    {
        return [
            'currency' => ['required', 'string', Rule::in(array_keys(config('mgv_currencies')))],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'timezone' => ['required', 'timezone'],
            'date_format' => ['required', 'string', Rule::in(['Y-m-d', 'd/m/Y', 'm/d/Y', 'd-m-Y', 'M j, Y'])],
            'locale' => ['required', 'string', 'max:12'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function taxRules(): array
    {
        return [
            'tax_enabled' => ['sometimes', 'boolean'],
            'prices_include_tax' => ['sometimes', 'boolean'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'tax_label' => ['required', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function orderRules(): array
    {
        return [
            'guest_checkout' => ['sometimes', 'boolean'],
            'minimum_order_amount' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'order_number_prefix' => ['required', 'string', 'max:20'],
            'order_number_format' => ['sometimes', 'string', 'max:80'],
            'invoice_number_prefix' => ['sometimes', 'string', 'max:20'],
            'invoice_number_format' => ['sometimes', 'string', 'max:80'],
            'auto_confirm_orders' => ['sometimes', 'boolean'],
            'allow_reorder' => ['sometimes', 'boolean'],
            'allow_cod' => ['sometimes', 'boolean'],
            'allow_card' => ['sometimes', 'boolean'],
            'allow_razorpay' => ['sometimes', 'boolean'],
            'allow_stripe' => ['sometimes', 'boolean'],
            'shipments_enabled' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function inventoryRules(): array
    {
        return [
            'track_inventory' => ['sometimes', 'boolean'],
            'allow_backorders' => ['sometimes', 'boolean'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'hide_out_of_stock' => ['sometimes', 'boolean'],
            'stock_reduction_policy' => ['required', Rule::in(['on_place', 'on_payment'])],
            'stock_restoration_policy' => ['required', Rule::in(['on_cancel', 'on_refund', 'on_cancel_or_refund'])],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function catalogRules(): array
    {
        return [
            'product_seo' => ['sometimes', 'boolean'],
            'product_dimensions' => ['sometimes', 'boolean'],
            'show_prices' => ['sometimes', 'boolean'],
            'show_filters' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function customerRules(): array
    {
        return [
            'login_enabled' => ['sometimes', 'boolean'],
            'registration_enabled' => ['sometimes', 'boolean'],
            'require_email_verification' => ['sometimes', 'boolean'],
            'allow_guest_accounts' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function seoRules(): array
    {
        return [
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function socialRules(): array
    {
        return [
            'facebook' => ['nullable', 'url', 'max:255'],
            'instagram' => ['nullable', 'url', 'max:255'],
            'twitter' => ['nullable', 'url', 'max:255'],
            'youtube' => ['nullable', 'url', 'max:255'],
            'linkedin' => ['nullable', 'url', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emailRules(): array
    {
        return [
            'mail_from_name' => ['nullable', 'string', 'max:255'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_host' => ['nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'mail_encryption' => ['nullable', Rule::in(['tls', 'ssl', 'none'])],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function maintenanceRules(): array
    {
        return [
            'enabled' => ['sometimes', 'boolean'],
            'message' => ['required', 'string', 'max:1000'],
            'allow_admin_access' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $booleans = [
            'remove_logo', 'remove_favicon', 'tax_enabled', 'prices_include_tax',
            'guest_checkout', 'auto_confirm_orders', 'allow_reorder', 'allow_cod', 'allow_card', 'allow_razorpay', 'allow_stripe', 'shipments_enabled',
            'track_inventory', 'allow_backorders', 'hide_out_of_stock',
            'product_seo', 'product_dimensions', 'show_prices', 'show_filters',
            'login_enabled', 'registration_enabled', 'require_email_verification', 'allow_guest_accounts',
            'enabled', 'allow_admin_access', 'online_pricing', 'use_default_menu', 'reset',
        ];

        $merge = [];
        foreach ($booleans as $field) {
            if ($this->has($field)) {
                $merge[$field] = $this->boolean($field);
            }
        }

        $this->merge($merge);
    }
}
