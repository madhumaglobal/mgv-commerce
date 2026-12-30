<?php

namespace App\Modules\Inventory\Contracts;

use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Models\InventoryItem;

interface InventoryAdjustmentContract
{
    /**
     * Set absolute on-hand or apply a signed delta. Always records a movement.
     *
     * @param  array{absolute?: string|int, delta?: string|int, reason: string, actor_type?: string, actor_id?: string|null, location_id?: string|null}  $payload
     */
    public function adjust(ProductVariant|string $variant, array $payload): InventoryItem;
}
