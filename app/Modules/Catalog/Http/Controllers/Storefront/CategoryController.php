<?php

namespace App\Modules\Catalog\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Contracts\StorefrontCatalogContract;
use App\Modules\Catalog\Http\Controllers\Storefront\Concerns\RendersTheme;
use App\Modules\Catalog\Services\Storefront\ListingFilters;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    use RendersTheme;

    public function __construct(
        private readonly StorefrontCatalogContract $catalog,
    ) {}

    public function index(): View
    {
        return $this->themeView('pages.categories.index', [
            'categories' => $this->catalog->rootCategories(),
            'seo' => [
                'title' => 'Categories',
                'description' => 'Browse product categories.',
                'canonical' => route('storefront.categories.index'),
            ],
        ]);
    }

    public function show(Request $request, string $slug, ListingFilters $listingFilters): View
    {
        $category = $this->catalog->findActiveCategory($slug);
        $filters = $listingFilters->fromRequest($request);
        unset($filters['category_id']);

        return $this->themeView('pages.categories.show', [
            'category' => $category,
            'subcategories' => $category->children,
            'products' => $this->catalog->productsForCategory($category, $filters),
            'facets' => $listingFilters->enabled() ? $this->catalog->facets() : null,
            'filters' => $filters,
            'seo' => [
                'title' => $category->meta_title ?: $category->name,
                'description' => $category->meta_description ?: $category->description,
                'canonical' => route('storefront.categories.show', $category->slug),
            ],
        ]);
    }
}
