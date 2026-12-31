<?php

namespace App\Core\Themes;

use App\Core\Media\PublicUploads;
use App\Modules\Cart\Contracts\CartManagerContract;
use App\Modules\Catalog\Contracts\StockAvailabilityContract;
use App\Modules\Catalog\Contracts\StorefrontCatalogContract;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\Storefront\ActiveFilters;
use App\Modules\Content\Contracts\StorefrontContentContract;
use App\Modules\Content\Models\ContentPage;
use App\Modules\Store\Data\StoreSettingsData;
use App\Services\MgOne\VendorOfferCatalog;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Collection;

/**
 * Shared data every storefront page needs for its header, footer and product cards.
 */
class StorefrontLayout
{
    /**
     * @param  array<string, mixed>  $appearance
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function forPage(string $view, ?StoreSettingsData $store, array $appearance, array $data): array
    {
        $focused = str_starts_with($view, 'pages.checkout');
        $preview = (bool) ($data['appearancePreview'] ?? false);

        $pages = $store
            ? app(StorefrontContentContract::class)->footerPages()
            : collect();
        $menus = StorefrontMenu::normalize($store?->storefrontMenus, $appearance);
        $resolvedMenus = StorefrontMenu::resolve($menus, $appearance, ! $focused && (bool) $appearance['categories_dropdown']);
        $headerLinks = $focused ? [] : $resolvedMenus['header'];
        $showCategories = ! $focused && collect($headerLinks)->contains(fn (array $item): bool => $item['dropdown']);
        $showFooterShop = ! $focused && in_array('shop', $appearance['footer_columns'], true);
        $showFooterPages = ! $focused && in_array('pages', $appearance['footer_columns'], true);
        $showPolicyLinks = $view === 'pages.products.show';

        $footerInfoLinks = $showFooterPages ? $resolvedMenus['footer_pages'] : [];
        $footerPageSlugs = collect($footerInfoLinks)
            ->filter(fn (array $item): bool => $item['type'] === 'page')
            ->pluck('target')
            ->all();

        $cartCount = $store?->sellsOnline() && ! $focused
            ? app(CartManagerContract::class)->itemCount(request())
            : 0;

        return [
            'appearance' => $appearance,
            'appearanceCss' => StoreAppearance::css($appearance),
            'appearanceFonts' => StoreAppearance::fontAliases($appearance),
            'focusedLayout' => $focused,
            'appearancePreview' => $preview,
            'storeLogoUrl' => $store?->logoPath ? PublicUploads::url($store->logoPath) : null,
            'defaultLogos' => [
                'header' => $this->defaultLogos($appearance, 'header_background'),
                'footer' => $this->defaultLogos($appearance, 'footer_background'),
            ],
            'storeFaviconUrl' => $store?->faviconPath ? PublicUploads::url($store->faviconPath) : asset(config('mgv.store.default_favicon')),
            'storeAddress' => $store ? $this->address($store) : [],
            'storePhoneHref' => filled($store?->contactPhone) ? 'tel:'.preg_replace('/[^\d+]/', '', $store->contactPhone) : null,
            'socialLinks' => $this->socialLinks($store?->social ?? []),
            'headerLinks' => $headerLinks,
            'headerCategories' => $store && $showCategories
                ? app(StorefrontCatalogContract::class)->rootCategories()
                : collect(),
            'cartCount' => $cartCount,
            'footerShopLinks' => $showFooterShop ? $resolvedMenus['footer_shop'] : [],
            'footerInfoLinks' => $footerInfoLinks,
            'footerPages' => $showFooterPages
                ? $pages->filter(fn (ContentPage $page): bool => in_array($page->slug, $footerPageSlugs, true))
                    ->sortBy(fn (ContentPage $page): int => (int) array_search($page->slug, $footerPageSlugs, true))
                    ->values()
                : collect(),
            'policyPages' => $showPolicyLinks
                ? $pages->whereIn('slug', ['shipping', 'returns'])->keyBy('slug')
                : collect(),
            'vendorProductUrl' => app(VendorOfferCatalog::class)->vendor()['product_url'],
            'productCards' => $this->productCards($this->productsIn($data)),
            'showPrices' => $store?->showsProductPrices() ?? true,
            'showFilters' => $store?->showsProductFilters() ?? true,
            'activeFilters' => isset($data['filters'], $data['facets'])
                ? app(ActiveFilters::class)->chips(request(), $data['filters'], $data['facets'], $store?->currencySymbol ?? '$')
                : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $appearance
     * @return array{light: string, dark: string}
     */
    private function defaultLogos(array $appearance, string $background): array
    {
        return [
            'light' => StoreAppearance::defaultLogoUrl($appearance['colors']['light'][$background]),
            'dark' => StoreAppearance::defaultLogoUrl($appearance['colors']['dark'][$background]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Collection<array-key, Product>
     */
    private function productsIn(array $data): Collection
    {
        $products = collect();

        if (($data['products'] ?? null) instanceof Paginator) {
            $products = $products->merge($data['products']->items());
        }

        foreach ((array) ($data['sections'] ?? []) as $section) {
            $products = $products->merge($section['payload']['products'] ?? []);
        }

        $product = $data['product'] ?? null;

        if ($product instanceof Product && $product->relationLoaded('relatedProducts')) {
            $products = $products->merge($product->relatedProducts);
        }

        return $products->unique('id');
    }

    /**
     * @param  Collection<array-key, Product>  $products
     * @return array<string, array{price: string|null, compare_at: string|null, available: bool, quick_add_variant_id: string|null}>
     */
    private function productCards(Collection $products): array
    {
        if ($products->isEmpty()) {
            return [];
        }

        $variants = $products->flatMap(function (Product $product): array {
            foreach ([...$product->variants->all(), $product->defaultVariant] as $variant) {
                $variant?->setRelation('product', $product);
            }

            return $product->variants->all();
        });

        $availability = app(StockAvailabilityContract::class)->forVariants($variants->values());

        return $products->mapWithKeys(function (Product $product) use ($availability): array {
            $variant = $product->displayVariant();
            $purchasable = $product->variants->first(fn (ProductVariant $candidate): bool => $availability[$candidate->id]['available'] ?? false);

            return [$product->id => [
                'price' => $variant?->effectivePrice(),
                'compare_at' => $variant?->compareAtPrice(),
                'available' => $purchasable !== null,
                'quick_add_variant_id' => $product->isSimple() && $purchasable ? (string) $purchasable->id : null,
            ]];
        })->all();
    }

    /**
     * @return list<string>
     */
    private function address(StoreSettingsData $store): array
    {
        $locality = collect([$store->city, $store->state, $store->postalCode])->filter(fn (?string $part): bool => filled($part))->implode(', ');

        return array_values(array_filter(
            [$store->addressLine1, $store->addressLine2, $locality],
            fn (?string $part): bool => filled($part),
        ));
    }

    /**
     * @param  array<string, mixed>  $social
     * @return array<string, string>
     */
    private function socialLinks(array $social): array
    {
        return array_filter($social, fn (mixed $url): bool => is_string($url)
            && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true));
    }
}
