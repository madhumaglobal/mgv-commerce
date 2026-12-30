<?php

namespace App\Modules\Promotions\Services;

use App\Modules\Promotions\Contracts\CouponRedemptionContract;
use App\Modules\Promotions\Data\CouponApplicationContext;
use App\Modules\Promotions\Data\CouponDiscount;
use App\Modules\Promotions\Enums\CouponUsageStatus;
use App\Modules\Promotions\Models\Coupon;
use App\Modules\Promotions\Models\CouponUsage;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CouponRedemptionService implements CouponRedemptionContract
{
    public function __construct(
        private readonly CouponApplicator $applicator,
    ) {}

    public function quote(string $code, string $subtotal, ?CouponApplicationContext $context = null): CouponDiscount
    {
        return $this->applicator->apply($code, $subtotal, $context);
    }

    public function redeem(
        string $code,
        string $subtotal,
        ?CouponApplicationContext $context = null,
        ?string $orderId = null,
        ?string $cartId = null,
        ?array $meta = null,
    ): CouponUsage {
        $context ??= new CouponApplicationContext;

        return DB::transaction(function () use ($code, $subtotal, $context, $orderId, $cartId, $meta) {
            $normalized = strtoupper(trim($code));

            /** @var Coupon|null $coupon */
            $coupon = Coupon::query()
                ->where('code', $normalized)
                ->lockForUpdate()
                ->first();

            if (! $coupon) {
                throw new InvalidArgumentException('This coupon is invalid or expired.');
            }

            $coupon->load(['products:id', 'categories:id', 'customers:id']);

            // Validates schedule, restrictions, stacking, and usage ceilings under the row lock.
            $quote = $this->applicator->apply($normalized, $subtotal, $context);

            if ($coupon->usage_limit !== null) {
                $affected = Coupon::query()
                    ->whereKey($coupon->id)
                    ->whereColumn('times_used', '<', 'usage_limit')
                    ->increment('times_used');

                if ($affected === 0) {
                    throw new InvalidArgumentException('This coupon has reached its usage limit.');
                }
            } else {
                Coupon::query()->whereKey($coupon->id)->increment('times_used');
            }

            return CouponUsage::query()->create([
                'coupon_id' => $coupon->id,
                'customer_id' => $context->customerId,
                'order_id' => $orderId,
                'cart_id' => $cartId,
                'discount_amount' => $quote->amount,
                'free_shipping' => $quote->freeShipping,
                'status' => CouponUsageStatus::Redeemed,
                'redeemed_at' => now(),
                'meta' => $meta,
            ]);
        });
    }

    public function release(CouponUsage|string $usage): CouponUsage
    {
        return DB::transaction(function () use ($usage) {
            $record = $usage instanceof CouponUsage
                ? CouponUsage::query()->whereKey($usage->id)->lockForUpdate()->first()
                : CouponUsage::query()->whereKey($usage)->lockForUpdate()->first();

            if (! $record) {
                throw new InvalidArgumentException('Coupon usage record was not found.');
            }

            if ($record->status === CouponUsageStatus::Released) {
                return $record;
            }

            $record->forceFill([
                'status' => CouponUsageStatus::Released,
                'released_at' => now(),
            ])->save();

            Coupon::query()
                ->whereKey($record->coupon_id)
                ->where('times_used', '>', 0)
                ->decrement('times_used');

            return $record->fresh(['coupon', 'customer']) ?? $record;
        });
    }
}
