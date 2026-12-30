<?php

namespace App\Modules\Promotions\Contracts;

use App\Modules\Promotions\Models\Coupon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CouponReportContract
{
    /**
     * @return array{
     *   times_used: int,
     *   redeemed: int,
     *   released: int,
     *   remaining: int|null,
     *   total_discount: string,
     *   free_shipping_redemptions: int
     * }
     */
    public function summary(Coupon $coupon): array;

    public function usages(Coupon $coupon, int $perPage = 25): LengthAwarePaginator;
}
