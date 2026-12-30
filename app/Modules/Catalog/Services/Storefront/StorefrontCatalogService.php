<?php

namespace App\Modules\Catalog\Services\Storefront;

use App\Modules\Brands\Models\Brand;
use App\Modules\Catalog\Contracts\AttributeFilterContract;
use App\Modules\Catalog\Contracts\StockAvailabilityContract;
use App\Modules\Catalog\Contracts\StorefrontCatalogContract;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Categories\Models\Category;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class StorefrontCatalogService implements StorefrontCatalogContract
{
    public function __construct(
        private readonly AttributeFilterContract $attributeFilters,
        private readonly StockAvailabilityContract $stock,
    ) {}

    public function homepage(): array
    {
        return [
            'featured' => $this->baseProductQuery()
                ->featured()
                ->latest('published_at')
                ->limit(8)
                ->get(),
            'latest' => $this->baseProductQuery()
                ->latest('published_at')
                ->limit(8)
                ->get(),
            'categories' => $this->rootCategories()->take(8),
            'brands' => $this->activeBrands()->take(8),
        ];
    }

    public function products(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        return $this->paginate($this->filteredQuery($filters), $filters, $perPage);
    }

    public function findPublishedProduct(string $slug): Product
    {
        /** @var Product $product */
        $product = $this->baseProductQuery()
            ->where('slug', $slug)
            ->with([
                'brand',
                'categories' => fn ($q) => $q->where('is_active', true),
                'images',
                'variants' => fn ($q) => $q->orderBy('sort_order')->orderBy('sku'),
                'variants.attributeValues.attribute',
                'relatedProducts' => fn ($q) => $q->where('status', ProductStatus::Published)
                    ->with(['primaryImage', 'defaultVariant', 'variants', 'brand']),
                'attributes.values',
                'attributeValues.attribute',
                'attributeValues.attributeValue',
                'defaultVariant',
                'primaryImage',
            ])
            ->firstOrFail();

        return $product;
    }

    public function rootCategories(): Collection
    {
        return Category::query()
            ->active()
            ->roots()
            ->ordered()
            ->with(['children' => fn ($q) => $q->active()->ordered()])
            ->get();
    }

    public function findActiveCategory(string $slug): Category
    {
        return Category::query()
            ->active()
            ->where('slug', $slug)
            ->with(['children' => fn ($q) => $q->active()->ordered(), 'parent'])
            ->firstOrFail();
    }

    public function productsForCategory(Category $category, array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $ids = $this->categorySubtreeIds($category);
        $filters['category_ids'] = $ids;

        return $this->products($filters, $perPage);
    }

    public function activeBrands(): Collection
    {
        return Brand::query()->active()->ordered()->get();
    }

    public function findActiveBrand(string $slug): Brand
    {
        return Brand::query()->active()->where('slug', $slug)->firstOrFail();
    }

    public function productsForBrand(Brand $brand, array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $filters['brand_id'] = $brand->id;

        return $this->products($filters, $perPage);
    }

    public function facets(): array
    {
        $price = Product::query()
            ->where('status', ProductStatus::Published)
            ->whereNull('deleted_at')
            ->join('product_variants', 'product_variants.product_id', '=', 'products.id')
            ->where('product_variants.is_active', true)
            ->selectRaw('MIN('.ProductVariant::effectivePriceSql().') as min_price')
            ->selectRaw('MAX('.ProductVariant::effectivePriceSql().') as max_price')
            ->first();

        return [
            'categories' => $this->rootCategories(),
            'brands' => $this->activeBrands(),
            'attributes' => Attribute::query()
                ->active()
                ->filterable()
                ->ordered()
                ->with(['values' => fn ($q) => $q->active()->ordered()])
                ->get(),
            'price_min' => $price?->min_price,
            'price_max' => $price?->max_price,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(array $filters): Builder
    {
        $query = $this->baseProductQuery();

        if (! empty($filters['q'])) {
            $term = '%'.trim((string) $filters['q']).'%';
            $query->where(function (Builder $inner) use ($term) {
                $inner->where('name', 'like', $term)
                    ->orWhere('sku', 'like', $term)
                    ->orWhere('short_description', 'like', $term)
                    ->orWhereHas('variants', fn (Builder $v) => $v->where('sku', 'like', $term));
            });
        }

        if (! empty($filters['brand_id'])) {
            $query->where('brand_id', $filters['brand_id']);
        }

        if (! empty($filters['category_id'])) {
            $query->whereHas('categories', fn (Builder $c) => $c->whereKey($filters['category_id']));
        }

        if (! empty($filters['category_ids']) && is_array($filters['category_ids'])) {
            $query->whereHas('categories', fn (Builder $c) => $c->whereIn('categories.id', $filters['category_ids']));
        }

        if (isset($filters['price_min']) && is_numeric($filters['price_min'])) {
            $min = (float) $filters['price_min'];
            $query->whereHas('variants', function (Builder $v) use ($min) {
                $v->where('is_active', true)
                    ->whereRaw('CAST('.ProductVariant::effectivePriceSql().' AS REAL) >= ?', [$min]);
            });
        }

        if (isset($filters['price_max']) && is_numeric($filters['price_max'])) {
            $max = (float) $filters['price_max'];
            $query->whereHas('variants', function (Builder $v) use ($max) {
                $v->where('is_active', true)
                    ->whereRaw('CAST('.ProductVariant::effectivePriceSql().' AS REAL) <= ?', [$max]);
            });
        }

        $attributeFilters = [];
        foreach ((array) ($filters['attrs'] ?? []) as $code => $value) {
            if ($value === null || $value === '' || $value === []) {
                continue;
            }
            $attributeFilters[(string) $code] = $value;
        }

        if ($attributeFilters !== []) {
            $this->attributeFilters->apply($query, $attributeFilters);
        }

        if ($this->shouldHideOutOfStock()) {
            $query->whereHas('variants', fn (Builder $v) => $v->where('is_active', true));
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function paginate(Builder $query, array $filters, int $perPage): LengthAwarePaginator
    {
        $sort = (string) ($filters['sort'] ?? 'newest');

        $sorted = match ($sort) {
            'name_asc' => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            'price_asc' => $query->orderBy(
                ProductVariant::query()
                    ->selectRaw('MIN('.ProductVariant::effectivePriceSql().')')
                    ->whereColumn('product_variants.product_id', 'products.id')
                    ->where('is_active', true)
            ),
            'price_desc' => $query->orderByDesc(
                ProductVariant::query()
                    ->selectRaw('MIN('.ProductVariant::effectivePriceSql().')')
                    ->whereColumn('product_variants.product_id', 'products.id')
                    ->where('is_active', true)
            ),
            default => $query->latest('published_at'),
        };

        return $sorted
            ->paginate($perPage)
            ->withQueryString();
    }

    private function baseProductQuery(): Builder
    {
        return Product::query()
            ->published()
            ->whereNull('deleted_at')
            ->with(['primaryImage', 'defaultVariant', 'variants', 'brand']);
    }

    /**
     * @return list<string>
     */
    private function categorySubtreeIds(Category $category): array
    {
        $ids = Category::query()
            ->active()
            ->where(function (Builder $q) use ($category) {
                $q->whereKey($category->id)
                    ->orWhere('path', 'like', $category->path.'/%');
            })
            ->pluck('id')
            ->all();

        return array_map('strval', $ids);
    }

    private function shouldHideOutOfStock(): bool
    {
        try {
            return (bool) (app(StoreSettingsContract::class)->current()->inventory['hide_out_of_stock'] ?? false);
        } catch (\Throwable) {
            return false;
        }
    }
}
