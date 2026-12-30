<?php

namespace App\Modules\Api\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Modules\Api\Http\Resources\BrandResource;
use App\Modules\Api\Support\ApiResponse;
use App\Modules\Brands\Models\Brand;
use App\Modules\Catalog\Contracts\StorefrontCatalogContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class BrandController extends Controller
{
    public function __construct(private readonly StorefrontCatalogContract $catalog) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success(BrandResource::collection($this->catalog->activeBrands()));
    }

    public function show(string $idOrSlug): JsonResponse
    {
        if (Str::isUlid($idOrSlug)) {
            $brand = Brand::query()->active()->whereKey($idOrSlug)->firstOrFail();
        } else {
            $brand = $this->catalog->findActiveBrand($idOrSlug);
        }

        return ApiResponse::success(new BrandResource($brand));
    }
}
