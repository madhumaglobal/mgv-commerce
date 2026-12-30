<?php

namespace App\Modules\Catalog\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Contracts\StorefrontCatalogContract;
use App\Modules\Catalog\Http\Controllers\Storefront\Concerns\RendersTheme;
use App\Modules\Catalog\Services\Storefront\ListingFilters;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    use RendersTheme;

    public function __construct(
        private readonly StorefrontCatalogContract $catalog,
    ) {}

    public function index(): View
    {
        return $this->themeView('pages.brands.index', [
            'brands' => $this->catalog->activeBrands(),
            'seo' => [
                'title' => 'Brands',
                'description' => 'Shop by brand.',
                'canonical' => route('storefront.brands.index'),
            ],
        ]);
    }

    public function show(Request $request, string $slug, ListingFilters $listingFilters): View
    {
        $brand = $this->catalog->findActiveBrand($slug);
        $filters = $listingFilters->fromRequest($request);
        unset($filters['brand_id']);

        return $this->themeView('pages.brands.show', [
            'brand' => $brand,
            'products' => $this->catalog->productsForBrand($brand, $filters),
            'facets' => $listingFilters->enabled() ? $this->catalog->facets() : null,
            'filters' => $filters,
            'seo' => [
                'title' => $brand->meta_title ?: $brand->name,
                'description' => $brand->meta_description ?: $brand->description,
                'canonical' => route('storefront.brands.show', $brand->slug),
                'og_image' => $brand->imageUrl(),
            ],
        ]);
    }
}
