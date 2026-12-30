<?php

namespace App\Modules\Inventory\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface InventoryReportContract
{
    /**
     * @return array{on_hand: int, reserved: int, available: int, low_stock: int, out_of_stock: int, tracked_skus: int}
     */
    public function summary(?string $locationId = null): array;

    /**
     * @param  array{q?: string|null, status?: string|null, location_id?: string|null}  $filters
     */
    public function items(array $filters = [], int $perPage = 25): LengthAwarePaginator;

    /**
     * @param  array{q?: string|null, type?: string|null, location_id?: string|null, variant_id?: string|null}  $filters
     */
    public function movements(array $filters = [], int $perPage = 25): LengthAwarePaginator;

    /**
     * Low-stock and out-of-stock rows for the reports screen.
     *
     * @param  array{location_id?: string|null}  $filters
     */
    public function alerts(array $filters = [], int $perPage = 25): LengthAwarePaginator;
}
