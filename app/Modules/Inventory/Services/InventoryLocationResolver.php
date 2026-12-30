<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Contracts\InventoryLocationResolverContract;
use App\Modules\Inventory\Exceptions\InventoryException;
use App\Modules\Inventory\Models\InventoryLocation;
use Illuminate\Support\Facades\DB;

class InventoryLocationResolver implements InventoryLocationResolverContract
{
    public function defaultLocation(): InventoryLocation
    {
        $existing = InventoryLocation::query()
            ->where('is_default', true)
            ->where('is_active', true)
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () {
            $locked = InventoryLocation::query()
                ->where('code', InventoryLocation::DEFAULT_CODE)
                ->lockForUpdate()
                ->first();

            if ($locked) {
                if (! $locked->is_default) {
                    InventoryLocation::query()->where('is_default', true)->update(['is_default' => false]);
                    $locked->forceFill(['is_default' => true, 'is_active' => true])->save();
                }

                return $locked;
            }

            InventoryLocation::query()->where('is_default', true)->update(['is_default' => false]);

            return InventoryLocation::query()->create([
                'code' => InventoryLocation::DEFAULT_CODE,
                'name' => 'Default warehouse',
                'is_default' => true,
                'is_active' => true,
            ]);
        });
    }

    public function find(?string $locationId = null): InventoryLocation
    {
        if (! filled($locationId)) {
            return $this->defaultLocation();
        }

        $location = InventoryLocation::query()
            ->whereKey($locationId)
            ->where('is_active', true)
            ->first();

        if (! $location) {
            throw new InventoryException('Inventory location was not found.');
        }

        return $location;
    }
}
