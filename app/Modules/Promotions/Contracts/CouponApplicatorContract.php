<?php

namespace App\Modules\Promotions\Contracts;

use App\Modules\Promotions\Data\CouponApplicationContext;
use App\Modules\Promotions\Data\CouponDiscount;
use InvalidArgumentException;

interface CouponApplicatorContract
{
    /**
     * Quote a coupon against cart totals. Never trusts browser-submitted prices.
     *
     * @throws InvalidArgumentException when the coupon is invalid or ineligible
     */
    public function apply(string $code, string $subtotal, ?CouponApplicationContext $context = null): CouponDiscount;
}
