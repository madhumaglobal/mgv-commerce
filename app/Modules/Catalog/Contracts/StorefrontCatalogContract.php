<?php

namespace App\Modules\Catalog\Contracts;

use App\Modules\Brands\Models\Brand;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Categories\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface StorefrontCatalogContract
{
    /**
     * @return array{
     *   featured: Collection<int, Product>,
     *   latest: Collection<int, Product>,
     *   categories: Collection<int, Category>,
     *   brands: Collection<int, Brand>
     * }
     */
    public function homepage(): array;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function products(array $filters = [], int $perPage = 12): LengthAwarePaginator;

    public function findPublishedProduct(string $slug): Product;

    /**
     * @return Collection<int, Category>
     */
    public function rootCategories(): Collection;

    public function findActiveCategory(string $slug): Category;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function productsForCategory(Category $category, array $filters = [], int $perPage = 12): LengthAwarePaginator;

    /**
     * @return Collection<int, Brand>
     */
    public function activeBrands(): Collection;

    public function findActiveBrand(string $slug): Brand;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function productsForBrand(Brand $brand, array $filters = [], int $perPage = 12): LengthAwarePaginator;

    /**
     * Facet data for listing sidebars.
     *
     * @return array{
     *   categories: Collection<int, Category>,
     *   brands: Collection<int, Brand>,
     *   attributes: Collection<int, Attribute>,
     *   price_min: string|null,
     *   price_max: string|null
     * }
     */
    public function facets(): array;
}
