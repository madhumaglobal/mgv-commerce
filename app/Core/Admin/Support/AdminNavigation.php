<?php

namespace App\Core\Admin\Support;

use App\Models\User;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Store\Data\StoreSettingsData;
use Throwable;

class AdminNavigation
{
    /**
     * Items that can never be hidden, so nobody is locked out of the menu settings.
     *
     * @var list<string>
     */
    public const LOCKED = ['dashboard', 'store-settings'];

    /**
     * Menu for a user: the store's menu choices, limited to what the user's roles allow.
     *
     * @return list<array{label: string, items: list<array<string, mixed>>}>
     */
    public function for(User $user): array
    {
        return collect($this->configurable())
            ->map(fn (array $group) => [
                'label' => $group['label'],
                'items' => collect($group['items'])
                    ->filter(fn (array $item) => $item['visible'] && $user->can($item['permission']))
                    ->values()
                    ->all(),
            ])
            ->filter(fn (array $group) => $group['items'] !== [])
            ->values()
            ->all();
    }

    /**
     * Every menu item in the store's saved order, flagged as visible and locked.
     *
     * @return list<array{label: string, items: list<array<string, mixed>>}>
     */
    public function configurable(): array
    {
        $menu = $this->menu();
        $positions = array_flip($menu['order']);

        return collect($this->groups())
            ->map(fn (array $group) => [
                'label' => $group['label'],
                'items' => collect($group['items'])
                    ->map(fn (array $item) => [
                        ...$item,
                        'locked' => in_array($item['key'], self::LOCKED, true),
                        'visible' => in_array($item['key'], self::LOCKED, true) || ! in_array($item['key'], $menu['hidden'], true),
                    ])
                    ->sortBy(fn (array $item) => $positions[$item['key']] ?? PHP_INT_MAX)
                    ->values()
                    ->all(),
            ])
            ->all();
    }

    /**
     * The menu in effect: the saved one, or the store type's default.
     *
     * @return array{hidden: list<string>, order: list<string>}
     */
    public function menu(): array
    {
        $settings = $this->settings();

        return [
            'hidden' => $settings?->adminMenu['hidden'] ?? $settings?->type()->hiddenNavigation() ?? [],
            'order' => $settings?->adminMenu['order'] ?? [],
        ];
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return collect($this->groups())->pluck('items')->collapse()->pluck('key')->all();
    }

    private function settings(): ?StoreSettingsData
    {
        try {
            return app(StoreSettingsContract::class)->current();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return list<array{label: string, items: list<array<string, mixed>>}>
     */
    private function groups(): array
    {
        return [
            [
                'label' => 'Overview',
                'items' => [
                    ['key' => 'dashboard', 'label' => 'Dashboard', 'route' => 'admin.dashboard', 'permission' => 'admin.access', 'icon' => 'dashboard'],
                ],
            ],
            [
                'label' => 'Commerce',
                'items' => [
                    ['key' => 'counter-sale', 'label' => 'Counter sale', 'route' => 'admin.counter-sale.create', 'permission' => 'orders.manage', 'icon' => 'counter-sale'],
                    ['key' => 'purchases', 'label' => 'Purchases', 'route' => 'admin.purchases.index', 'permission' => 'purchases.view', 'icon' => 'purchases'],
                    ['key' => 'suppliers', 'label' => 'Suppliers', 'route' => 'admin.suppliers.index', 'permission' => 'purchases.view', 'icon' => 'suppliers'],
                    ['key' => 'categories', 'label' => 'Categories', 'route' => 'admin.categories.index', 'permission' => 'categories.view', 'icon' => 'categories'],
                    ['key' => 'brands', 'label' => 'Brands', 'route' => 'admin.brands.index', 'permission' => 'brands.view', 'icon' => 'brands'],
                    ['key' => 'attributes', 'label' => 'Attributes', 'route' => 'admin.attributes.index', 'permission' => 'catalog.view', 'icon' => 'attributes'],
                    ['key' => 'products', 'label' => 'Products', 'route' => 'admin.products.index', 'permission' => 'products.view', 'icon' => 'products'],
                    ['key' => 'weight-units', 'label' => 'Units', 'route' => 'admin.weight-units.index', 'permission' => 'products.view', 'icon' => 'weight-units'],
                    ['key' => 'pages', 'label' => 'Pages', 'route' => 'admin.content.pages.index', 'permission' => 'content.view', 'icon' => 'pages'],
                    ['key' => 'banners', 'label' => 'Banners', 'route' => 'admin.content.banners.index', 'permission' => 'content.view', 'icon' => 'banners'],
                    ['key' => 'homepage', 'label' => 'Homepage', 'route' => 'admin.content.sections.index', 'permission' => 'content.view', 'icon' => 'homepage'],
                    ['key' => 'orders', 'label' => 'Orders', 'route' => 'admin.orders.index', 'permission' => 'orders.view', 'icon' => 'orders'],
                    ['key' => 'customers', 'label' => 'Customers', 'route' => 'admin.customers.index', 'permission' => 'customers.view', 'icon' => 'customers'],
                    ['key' => 'inventory', 'label' => 'Inventory', 'route' => 'admin.inventory.items.index', 'permission' => 'inventory.view', 'icon' => 'inventory'],
                    ['key' => 'promotions', 'label' => 'Promotions', 'route' => 'admin.promotions.coupons.index', 'permission' => 'promotions.view', 'icon' => 'promotions'],
                    ['key' => 'tax', 'label' => 'Tax', 'route' => 'admin.tax.classes.index', 'permission' => 'tax.view', 'icon' => 'tax'],
                    ['key' => 'shipping', 'label' => 'Shipping', 'route' => 'admin.shipping.shipments.index', 'permission' => 'shipping.view', 'icon' => 'shipping'],
                    ['key' => 'payments', 'label' => 'Payments', 'route' => 'admin.payments.gateways.index', 'permission' => 'payments.view', 'icon' => 'payments'],
                    ['key' => 'cod', 'label' => 'COD collections', 'route' => 'admin.payments.cod.index', 'permission' => 'payments.view', 'icon' => 'cod'],
                    ['key' => 'reports', 'label' => 'Reports', 'route' => 'admin.reports.index', 'permission' => 'reports.view', 'icon' => 'reports'],
                ],
            ],
            [
                'label' => 'Administration',
                'items' => [
                    ['key' => 'users', 'label' => 'Users', 'route' => 'admin.users.index', 'permission' => 'users.view', 'icon' => 'users'],
                    ['key' => 'roles', 'label' => 'Roles', 'route' => 'admin.roles.index', 'permission' => 'roles.view', 'icon' => 'roles'],
                    ['key' => 'store-settings', 'label' => 'Store settings', 'route' => 'admin.store.settings.edit', 'permission' => 'store.settings.manage', 'icon' => 'settings', 'route_params' => ['section' => 'general']],
                    ['key' => 'themes', 'label' => 'Themes', 'route' => 'admin.themes.index', 'permission' => 'themes.view', 'icon' => 'themes'],
                    ['key' => 'extensions', 'label' => 'Extensions', 'route' => 'admin.extensions.index', 'permission' => 'extensions.view', 'icon' => 'extensions'],
                    ['key' => 'services', 'label' => 'Services', 'route' => 'admin.services.index', 'permission' => 'admin.access', 'icon' => 'services'],
                    ['key' => 'license', 'label' => 'Pro license', 'route' => 'admin.license.index', 'permission' => 'admin.access', 'icon' => 'license'],
                    ['key' => 'updates', 'label' => 'Updates', 'route' => 'admin.updates.index', 'permission' => 'admin.access', 'icon' => 'updates'],
                    ['key' => 'support', 'label' => 'Support', 'route' => 'admin.support.index', 'permission' => 'admin.access', 'icon' => 'support'],
                ],
            ],
        ];
    }
}
