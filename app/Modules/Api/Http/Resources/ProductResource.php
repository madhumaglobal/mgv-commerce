<?php

namespace App\Modules\Api\Http\Resources;

use App\Core\Support\Money;
use App\Modules\Api\Support\ApiMoney;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'type' => $this->type?->value,
            'status' => $this->status?->value,
            'sku' => $this->sku,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'brand_id' => $this->brand_id,
            'is_featured' => (bool) $this->is_featured,
            'published_at' => $this->published_at?->toIso8601String(),
            'variants' => $this->whenLoaded('variants', fn () => $this->variants->map(
                fn (ProductVariant $variant) => $this->variantPayload($variant),
            )->values()->all()),
            'categories' => $this->whenLoaded('categories', fn () => $this->categories->map(fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ])->values()->all()),
            'brand' => $this->whenLoaded('brand', fn () => $this->brand ? new BrandResource($this->brand) : null),
            'primary_image' => $this->whenLoaded('primaryImage', fn () => $this->primaryImage ? [
                'url' => $this->primaryImage->url(),
            ] : null),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function variantPayload(ProductVariant $variant): array
    {
        $onSale = Money::isLessThan($variant->effectivePrice(), $variant->regular_price);

        return [
            'id' => $variant->id,
            'sku' => $variant->sku,
            'name' => $variant->name,
            'price' => ApiMoney::format($variant->effectivePrice()),
            'compare_at_price' => $onSale ? ApiMoney::format($variant->regular_price) : null,
            'is_default' => (bool) $variant->is_default,
            'is_active' => (bool) $variant->is_active,
        ];
    }
}
