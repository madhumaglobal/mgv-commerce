<?php

namespace App\Modules\Catalog\Http\Controllers\Storefront;

use App\Core\Support\Money;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Contracts\StockAvailabilityContract;
use App\Modules\Catalog\Contracts\StorefrontCatalogContract;
use App\Modules\Catalog\Http\Controllers\Storefront\Concerns\RendersTheme;
use App\Modules\Catalog\Services\Storefront\ListingFilters;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ProductController extends Controller
{
    use RendersTheme;

    public function __construct(
        private readonly StorefrontCatalogContract $catalog,
        private readonly StockAvailabilityContract $stock,
    ) {}

    public function index(Request $request, ListingFilters $listingFilters): View
    {
        $filters = $listingFilters->fromRequest($request);
        $products = $this->catalog->products($filters);
        $facets = $listingFilters->enabled() ? $this->catalog->facets() : null;
        $isSearch = $request->routeIs('storefront.search') || filled($filters['q'] ?? null);

        return $this->themeView('pages.products.index', [
            'products' => $products,
            'facets' => $facets,
            'filters' => $filters,
            'heading' => $isSearch ? 'Search results' : 'Products',
            'subheading' => $isSearch && filled($filters['q'] ?? null)
                ? 'Showing matches for “'.$filters['q'].'”.'
                : null,
            'preserveQuery' => array_filter([
                'q' => $filters['q'] ?? null,
            ]),
            'seo' => [
                'title' => $isSearch && filled($filters['q'] ?? null) ? 'Search: '.$filters['q'] : ($isSearch ? 'Search' : 'Products'),
                'description' => 'Browse our product catalog.',
                'canonical' => $isSearch
                    ? route('storefront.search', array_filter(['q' => $filters['q'] ?? null]))
                    : route('storefront.products.index'),
            ],
        ]);
    }

    public function show(string $slug): View
    {
        $product = $this->catalog->findPublishedProduct($slug);
        foreach ([...$product->variants->all(), $product->defaultVariant] as $variant) {
            $variant?->setRelation('product', $product);
        }
        $availability = $this->stock->forVariants($product->variants);
        $selected = $product->defaultVariant && ($availability[$product->defaultVariant->id]['available'] ?? false)
            ? $product->defaultVariant
            : $product->variants->first(fn ($v) => $availability[$v->id]['available'] ?? false);

        return $this->themeView('pages.products.show', [
            'product' => $product,
            'availability' => $availability,
            'selectedVariant' => $selected,
            'productAvailable' => $availability->contains(fn (array $status): bool => $status['available']),
            'specifications' => $product->specifications((bool) config('mgv.store.product_dimensions', true)),
            'seo' => [
                'title' => $product->seo_title ?: $product->name,
                'description' => $product->seo_description ?: $product->short_description,
                'canonical' => route('storefront.products.show', $product->slug),
                'og_image' => $product->primaryImage?->url(),
                'json_ld' => $this->productJsonLd($product, $selected, $availability),
            ],
        ]);
    }

    /**
     * @param  Collection<string, array{available: bool, quantity: string|null, label: string}>  $availability
     * @return array<string, mixed>
     */
    private function productJsonLd($product, $selected, $availability): array
    {
        $offers = [];
        foreach ($product->variants->where('is_active', true) as $variant) {
            $stock = $availability[$variant->id] ?? ['available' => false];
            $offers[] = [
                '@type' => 'Offer',
                'sku' => $variant->sku,
                'price' => Money::format($variant->effectivePrice()),
                'priceCurrency' => config('mgv.store.currency', 'USD'),
                'availability' => ($stock['available'] ?? false)
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
            ];
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => $product->short_description,
            'sku' => $selected?->sku ?? $product->sku,
            'image' => $product->images->map->url()->all(),
            'brand' => $product->brand ? [
                '@type' => 'Brand',
                'name' => $product->brand->name,
            ] : null,
        ];

        if (config('mgv.store.show_prices', true)) {
            $schema['offers'] = $offers;
        }

        return $schema;
    }
}
