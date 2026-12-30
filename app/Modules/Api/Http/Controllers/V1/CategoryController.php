<?php

namespace App\Modules\Api\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Modules\Api\Http\Resources\CategoryResource;
use App\Modules\Api\Support\ApiResponse;
use App\Modules\Catalog\Contracts\StorefrontCatalogContract;
use App\Modules\Categories\Contracts\CategoryRepositoryContract;
use App\Modules\Categories\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function __construct(
        private readonly StorefrontCatalogContract $catalog,
        private readonly CategoryRepositoryContract $categories,
    ) {}

    public function index(Request $request): JsonResponse
    {
        if ($request->string('format')->toString() === 'tree') {
            $tree = $this->categories->tree(activeOnly: true);

            return ApiResponse::success($tree);
        }

        $roots = $this->catalog->rootCategories();

        return ApiResponse::success(CategoryResource::collection($roots));
    }

    public function show(string $idOrSlug): JsonResponse
    {
        if (Str::isUlid($idOrSlug)) {
            $category = Category::query()
                ->active()
                ->whereKey($idOrSlug)
                ->with(['children' => fn ($query) => $query->active()->ordered(), 'parent'])
                ->firstOrFail();
        } else {
            $category = $this->catalog->findActiveCategory($idOrSlug);
        }

        return ApiResponse::success(new CategoryResource($category));
    }
}
