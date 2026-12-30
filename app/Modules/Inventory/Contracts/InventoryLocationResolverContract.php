<?php

namespace App\Modules\Inventory\Contracts;

use App\Modules\Inventory\Models\InventoryLocation;

/**
 * Resolves fulfillment locations. v1.0 returns a single default location;
 * future multi-warehouse implementations can choose by address/channel.
 */
interface InventoryLocationResolverContract
{
    public function defaultLocation(): InventoryLocation;

    public function find(?string $locationId = null): InventoryLocation;
}
