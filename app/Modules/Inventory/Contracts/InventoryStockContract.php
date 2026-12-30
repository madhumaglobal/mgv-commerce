<?php

namespace App\Modules\Inventory\Contracts;

use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Models\InventoryItem;

interface InventoryStockContract
{
    public function itemForVariant(ProductVariant|string $variant, ?string $locationId = null): ?InventoryItem;

    public function availableQuantity(ProductVariant|string $variant, ?string $locationId = null): ?string;

    /**
     * Batch available quantities keyed by product_variant_id.
     * Missing inventory rows are omitted (caller treats as untracked).
     *
     * @param  list<string>  $variantIds
     * @return array<string, string>
     */
    public function availableQuantities(array $variantIds, ?string $locationId = null): array;

    /**
     * Ensure an inventory row exists for the variant at the location.
     */
    public function ensureItem(ProductVariant $variant, ?string $locationId = null): InventoryItem;
}
