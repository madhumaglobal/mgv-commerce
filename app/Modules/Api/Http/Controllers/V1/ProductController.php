<?php

namespace App\Modules\Api\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Modules\Api\Http\Resources\ProductResource;
use App\Modules\Api\Support\ApiQuery;
use App\Modules\Api\Support\ApiResponse;
use App\Modules\Brands\Models\Brand;
use App\Modules\Catalog\Contracts\StorefrontCatalogContract;
use App\Modules\Catalog\Models\Product;
use App\Modules\Categories\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function __construct(private readonly StorefrontCatalogContract $catalog) {}

    public function index(Request $request): JsonResponse
    {
        $filters = [
            'q' => $request->string('q')->toString() ?: null,
            'sort' => $this->catalogSort($request),
        ];

        $brandId = $this->resolveBrandId($request);
        if ($brandId !== null) {
            $filters['brand_id'] = $brandId;
        }

        $categoryId = $this->resolveCategoryId($request);
        if ($categoryId !== null) {
            $filters['category_id'] = $categoryId;
        }

        $perPage = ApiQuery::perPage($request);
        $paginator = $this->catalog->products($filters, $perPage);

        return ApiResponse::success(ProductResource::collection($paginator));
    }

    public function show(string $idOrSlug): JsonResponse
    {
        if (Str::isUlid($idOrSlug)) {
            $product = Product::query()
                ->published()
                ->whereNull('deleted_at')
                ->whereKey($idOrSlug)
                ->with([
                    'brand',
                    'categories' => fn ($query) => $query->where('is_active', true),
                    'variants' => fn ($query) => $query->orderBy('sort_order')->orderBy('sku'),
                    'primaryImage',
                ])
                ->firstOrFail();
        } else {
            $product = $this->catalog->findPublishedProduct($idOrSlug);
        }

        return ApiResponse::success(new ProductResource($product));
    }

    private function catalogSort(Request $request): string
    {
        $sort = $request->string('sort')->toString();

        return match (true) {
            in_array($sort, ['newest', 'name_asc', 'name_desc', 'price_asc', 'price_desc'], true) => $sort,
            $sort === 'name' || $sort === 'published_at' => 'name_asc',
            $sort === '-name' => 'name_desc',
            $sort === 'price' => 'price_asc',
            $sort === '-price' => 'price_desc',
            $sort === '-published_at' || $sort === '-created_at' => 'newest',
            default => 'newest',
        };
    }

    private function resolveBrandId(Request $request): ?string
    {
        if (! $request->filled('brand')) {
            return null;
        }

        $brand = $request->string('brand')->toString();

        if (Str::isUlid($brand)) {
            return $brand;
        }

        return Brand::query()->active()->where('slug', $brand)->value('id');
    }

    private function resolveCategoryId(Request $request): ?string
    {
        if (! $request->filled('category')) {
            return null;
        }

        $category = $request->string('category')->toString();

        if (Str::isUlid($category)) {
            return $category;
        }

        return Category::query()->active()->where('slug', $category)->value('id');
    }
}
