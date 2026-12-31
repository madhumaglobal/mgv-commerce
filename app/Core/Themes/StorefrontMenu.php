<?php

namespace App\Core\Themes;

use App\Modules\Brands\Models\Brand;
use App\Modules\Categories\Models\Category;
use App\Modules\Content\Models\ContentPage;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Admin-managed public website menus: defaults, stored items, and safe resolved links.
 */
final class StorefrontMenu
{
    public const MAX_ITEMS = 20;

    /**
     * @var array<string, string>
     */
    public const LOCATIONS = [
        'header' => 'Header',
        'footer_shop' => 'Footer shop',
        'footer_pages' => 'Footer information',
    ];

    /**
     * @var array<string, array{label: string, route: string, current: list<string>}>
     */
    public const ROUTES = [
        'home' => ['label' => 'Home', 'route' => 'storefront.home', 'current' => ['storefront.home']],
        'products' => ['label' => 'Products', 'route' => 'storefront.products.index', 'current' => ['storefront.products.*', 'storefront.search']],
        'categories' => ['label' => 'Categories', 'route' => 'storefront.categories.index', 'current' => ['storefront.categories.*']],
        'brands' => ['label' => 'Brands', 'route' => 'storefront.brands.index', 'current' => ['storefront.brands.*']],
        'contact' => ['label' => 'Contact', 'route' => 'storefront.contact', 'current' => ['storefront.contact']],
        'search' => ['label' => 'Search', 'route' => 'storefront.search', 'current' => ['storefront.search']],
    ];

    /**
     * @var array<string, string>
     */
    public const TYPES = [
        'route' => 'Store page',
        'page' => 'Content page',
        'category' => 'Category',
        'brand' => 'Brand',
        'custom' => 'Custom link',
    ];

    /**
     * @param  array<string, mixed>  $appearance
     * @return array<string, list<array{id: string, type: string, target: string, label: string, visible: bool, new_tab: bool}>>
     */
    public static function defaults(?array $appearance = null): array
    {
        $appearance = StoreAppearance::normalize($appearance);
        $headerRoutes = $appearance['nav_links'] !== [] ? $appearance['nav_links'] : [];

        return [
            'header' => array_map(self::routeItem(...), $headerRoutes),
            'footer_shop' => [
                self::routeItem('products', 'All products'),
                self::routeItem('categories'),
                self::routeItem('brands'),
                self::routeItem('contact'),
            ],
            'footer_pages' => array_map(
                fn (string $slug): array => self::pageItem($slug),
                $appearance['footer_pages'],
            ),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $stored
     * @param  array<string, mixed>  $appearance
     * @return array<string, list<array{id: string, type: string, target: string, label: string, visible: bool, new_tab: bool}>>
     */
    public static function normalize(?array $stored, array $appearance): array
    {
        $defaults = self::defaults($appearance);

        if ($stored === null) {
            return $defaults;
        }

        $menus = [];

        foreach (array_keys(self::LOCATIONS) as $location) {
            $items = $stored[$location] ?? null;
            $menus[$location] = is_array($items)
                ? self::normalizeItems($items)
                : $defaults[$location];
        }

        return $menus;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array{id: string, type: string, target: string, label: string, visible: bool, new_tab: bool}>
     */
    public static function normalizeItems(array $items): array
    {
        $normalized = [];
        $seen = [];

        foreach ($items as $item) {
            if (! is_array($item) || count($normalized) >= self::MAX_ITEMS) {
                continue;
            }

            $type = is_string($item['type'] ?? null) ? $item['type'] : '';
            $target = is_string($item['target'] ?? null) ? trim($item['target']) : '';
            $label = is_string($item['label'] ?? null) ? mb_substr(trim($item['label']), 0, 80) : '';

            if (! isset(self::TYPES[$type]) || ! self::isValidTarget($type, $target)) {
                continue;
            }

            $id = is_string($item['id'] ?? null) && $item['id'] !== ''
                ? mb_substr($item['id'], 0, 80)
                : $type.':'.$target.':'.Str::lower(Str::random(6));

            if (isset($seen[$id])) {
                $id .= ':'.Str::lower(Str::random(4));
            }

            $seen[$id] = true;
            $normalized[] = [
                'id' => $id,
                'type' => $type,
                'target' => $target,
                'label' => $label,
                'visible' => filter_var($item['visible'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'new_tab' => filter_var($item['new_tab'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<string, list<array{id: string, type: string, target: string, label: string, visible: bool, new_tab: bool}>>  $menus
     * @param  array<string, mixed>  $appearance
     * @return array{header: list<array<string, mixed>>, footer_shop: list<array<string, mixed>>, footer_pages: list<array<string, mixed>>}
     */
    public static function resolve(array $menus, array $appearance, bool $categoriesDropdown): array
    {
        $pages = self::pagesFor($menus);
        $categories = self::categoriesFor($menus);
        $brands = self::brandsFor($menus);
        $resolved = [];

        foreach (array_keys(self::LOCATIONS) as $location) {
            $resolved[$location] = [];

            foreach ($menus[$location] as $item) {
                if (! $item['visible']) {
                    continue;
                }

                $link = self::resolveItem($item, $pages, $categories, $brands, $appearance, $categoriesDropdown);

                if ($link !== null) {
                    $resolved[$location][] = $link;
                }
            }
        }

        return $resolved;
    }

    /**
     * @param  array{id: string, type: string, target: string, label: string, visible: bool, new_tab: bool}  $item
     */
    public static function defaultLabel(array $item, ?Collection $pages = null, ?Collection $categories = null, ?Collection $brands = null): string
    {
        if ($item['label'] !== '') {
            return $item['label'];
        }

        return match ($item['type']) {
            'route' => self::ROUTES[$item['target']]['label'] ?? $item['target'],
            'page' => (string) ($pages?->get($item['target'])?->title ?? Str::headline(str_replace('-', ' ', $item['target']))),
            'category' => (string) ($categories?->get($item['target'])?->name ?? Str::headline(str_replace('-', ' ', $item['target']))),
            'brand' => (string) ($brands?->get($item['target'])?->name ?? Str::headline(str_replace('-', ' ', $item['target']))),
            default => $item['target'],
        };
    }

    public static function isValidTarget(string $type, string $target): bool
    {
        if ($target === '') {
            return false;
        }

        return match ($type) {
            'route' => isset(self::ROUTES[$target]),
            'page', 'category', 'brand' => preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $target) === 1,
            'custom' => StoreAppearance::isSafeLink($target),
            default => false,
        };
    }

    /**
     * @return array{id: string, type: string, target: string, label: string, visible: bool, new_tab: bool}
     */
    public static function routeItem(string $route, ?string $label = null): array
    {
        return [
            'id' => 'route:'.$route,
            'type' => 'route',
            'target' => $route,
            'label' => $label ?? (self::ROUTES[$route]['label'] ?? $route),
            'visible' => true,
            'new_tab' => false,
        ];
    }

    /**
     * @return array{id: string, type: string, target: string, label: string, visible: bool, new_tab: bool}
     */
    public static function pageItem(string $slug, string $label = ''): array
    {
        return [
            'id' => 'page:'.$slug,
            'type' => 'page',
            'target' => $slug,
            'label' => $label,
            'visible' => true,
            'new_tab' => false,
        ];
    }

    /**
     * @param  array<string, list<array{id: string, type: string, target: string, label: string, visible: bool, new_tab: bool}>>  $menus
     * @return Collection<string, ContentPage>
     */
    private static function pagesFor(array $menus): Collection
    {
        $slugs = self::targets($menus, 'page');

        if ($slugs === []) {
            return collect();
        }

        return ContentPage::query()->published()->whereIn('slug', $slugs)->get()->keyBy('slug');
    }

    /**
     * @param  array<string, list<array{id: string, type: string, target: string, label: string, visible: bool, new_tab: bool}>>  $menus
     * @return Collection<string, Category>
     */
    private static function categoriesFor(array $menus): Collection
    {
        $slugs = self::targets($menus, 'category');

        if ($slugs === []) {
            return collect();
        }

        return Category::query()->active()->whereIn('slug', $slugs)->get()->keyBy('slug');
    }

    /**
     * @param  array<string, list<array{id: string, type: string, target: string, label: string, visible: bool, new_tab: bool}>>  $menus
     * @return Collection<string, Brand>
     */
    private static function brandsFor(array $menus): Collection
    {
        $slugs = self::targets($menus, 'brand');

        if ($slugs === []) {
            return collect();
        }

        return Brand::query()->active()->whereIn('slug', $slugs)->get()->keyBy('slug');
    }

    /**
     * @param  array<string, list<array{id: string, type: string, target: string, label: string, visible: bool, new_tab: bool}>>  $menus
     * @return list<string>
     */
    private static function targets(array $menus, string $type): array
    {
        return collect($menus)
            ->flatten(1)
            ->filter(fn (array $item): bool => $item['visible'] && $item['type'] === $type)
            ->pluck('target')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array{id: string, type: string, target: string, label: string, visible: bool, new_tab: bool}  $item
     * @param  Collection<string, ContentPage>  $pages
     * @param  Collection<string, Category>  $categories
     * @param  Collection<string, Brand>  $brands
     * @param  array<string, mixed>  $appearance
     * @return array{id: string, type: string, target: string, key: string, label: string, url: string, new_tab: bool, current: bool, dropdown: bool}|null
     */
    private static function resolveItem(
        array $item,
        Collection $pages,
        Collection $categories,
        Collection $brands,
        array $appearance,
        bool $categoriesDropdown,
    ): ?array {
        $url = match ($item['type']) {
            'route' => isset(self::ROUTES[$item['target']]) ? route(self::ROUTES[$item['target']]['route']) : null,
            'page' => $pages->has($item['target']) ? route('storefront.pages.show', $item['target']) : null,
            'category' => $categories->has($item['target']) ? route('storefront.categories.show', $item['target']) : null,
            'brand' => $brands->has($item['target']) ? route('storefront.brands.show', $item['target']) : null,
            'custom' => self::customUrl($item['target']),
            default => null,
        };

        if ($url === null) {
            return null;
        }

        $current = match ($item['type']) {
            'route' => request()->routeIs(...self::ROUTES[$item['target']]['current']),
            'page' => request()->routeIs('storefront.pages.show') && request()->route('slug') === $item['target'],
            'category' => request()->routeIs('storefront.categories.show') && request()->route('slug') === $item['target'],
            'brand' => request()->routeIs('storefront.brands.show') && request()->route('slug') === $item['target'],
            default => false,
        };

        return [
            'id' => $item['id'],
            'type' => $item['type'],
            'target' => $item['target'],
            'key' => $item['type'] === 'route' ? $item['target'] : $item['id'],
            'label' => self::defaultLabel($item, $pages, $categories, $brands),
            'url' => $url,
            'new_tab' => $item['new_tab'],
            'current' => $current,
            'dropdown' => $item['type'] === 'route'
                && $item['target'] === 'categories'
                && $categoriesDropdown
                && $appearance['categories_dropdown'],
        ];
    }

    private static function customUrl(string $target): ?string
    {
        if (! StoreAppearance::isSafeLink($target)) {
            return null;
        }

        return str_starts_with($target, '/') ? url($target) : $target;
    }
}
