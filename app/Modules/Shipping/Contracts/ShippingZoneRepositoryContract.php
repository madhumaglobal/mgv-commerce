<?php

namespace App\Modules\Shipping\Contracts;

use App\Modules\Shipping\Models\ShippingMethod;
use App\Modules\Shipping\Models\ShippingZone;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ShippingZoneRepositoryContract
{
    public function paginate(?string $search = null, int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createZone(array $attributes): ShippingZone;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateZone(ShippingZone $zone, array $attributes): ShippingZone;

    public function deleteZone(ShippingZone $zone): void;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createMethod(ShippingZone $zone, array $attributes): ShippingMethod;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateMethod(ShippingMethod $method, array $attributes): ShippingMethod;

    public function deleteMethod(ShippingMethod $method): void;
}
