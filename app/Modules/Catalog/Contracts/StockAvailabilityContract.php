<?php

namespace App\Modules\Catalog\Contracts;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Support\Collection;

interface StockAvailabilityContract
{
    /**
     * @return array{available: bool, quantity: string|null, label: string}
     */
    public function forVariant(ProductVariant $variant): array;

    /**
     * True when the product has at least one publicly purchasable/in-stock variant.
     */
    public function productIsAvailable(Product $product): bool;

    /**
     * @param  Collection<int, ProductVariant>  $variants
     * @return Collection<string, array{available: bool, quantity: string|null, label: string}>
     */
    public function forVariants(Collection $variants): Collection;
}
