<?php

namespace App\Modules\Promotions\Contracts;

use App\Modules\Promotions\Models\Coupon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CouponRepositoryContract
{
    public function paginate(?string $search = null, ?string $status = null, int $perPage = 20): LengthAwarePaginator;

    public function find(string $id): ?Coupon;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Coupon;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Coupon $coupon, array $attributes): Coupon;

    public function delete(Coupon $coupon): void;
}
