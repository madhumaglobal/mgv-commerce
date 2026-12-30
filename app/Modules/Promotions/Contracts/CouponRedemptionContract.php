<?php

namespace App\Modules\Promotions\Contracts;

use App\Modules\Promotions\Data\CouponApplicationContext;
use App\Modules\Promotions\Data\CouponDiscount;
use App\Modules\Promotions\Models\CouponUsage;
use InvalidArgumentException;

interface CouponRedemptionContract
{
    /**
     * Atomically redeem a coupon for an order/cart. Prevents usage-limit races.
     *
     * @throws InvalidArgumentException when the coupon cannot be redeemed
     */
    public function redeem(
        string $code,
        string $subtotal,
        ?CouponApplicationContext $context = null,
        ?string $orderId = null,
        ?string $cartId = null,
        ?array $meta = null,
    ): CouponUsage;

    /**
     * Release a redeemed usage (refunds / cancelled orders). Restores usage capacity.
     */
    public function release(CouponUsage|string $usage): CouponUsage;

    /**
     * Re-quote without consuming usage (cart preview).
     */
    public function quote(string $code, string $subtotal, ?CouponApplicationContext $context = null): CouponDiscount;
}
