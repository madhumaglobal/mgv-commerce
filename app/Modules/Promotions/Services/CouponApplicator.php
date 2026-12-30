<?php

namespace App\Modules\Promotions\Services;

use App\Core\Support\Money;
use App\Modules\Promotions\Contracts\CouponApplicatorContract;
use App\Modules\Promotions\Data\CouponApplicationContext;
use App\Modules\Promotions\Data\CouponDiscount;
use App\Modules\Promotions\Enums\CouponType;
use App\Modules\Promotions\Enums\CouponUsageStatus;
use App\Modules\Promotions\Models\Coupon;
use App\Modules\Promotions\Models\CouponUsage;
use InvalidArgumentException;

class CouponApplicator implements CouponApplicatorContract
{
    public function apply(string $code, string $subtotal, ?CouponApplicationContext $context = null): CouponDiscount
    {
        $context ??= new CouponApplicationContext;
        $coupon = $this->findValidCoupon($code);

        $this->assertStackingAllowed($coupon, $context->existingCouponCodes);
        $this->assertCustomerAllowed($coupon, $context->customerId);
        $this->assertUsageAvailable($coupon, $context->customerId);

        $eligibleSubtotal = $this->eligibleSubtotal($coupon, $subtotal, $context->lines);

        if ($coupon->min_subtotal !== null && Money::isLessThan($eligibleSubtotal, (string) $coupon->min_subtotal)) {
            throw new InvalidArgumentException('Your cart does not meet the coupon minimum amount.');
        }

        if ($coupon->type === CouponType::FreeShipping) {
            return new CouponDiscount(
                code: $coupon->code,
                label: $coupon->name,
                amount: Money::zero(),
                type: $coupon->type->value,
                freeShipping: true,
                couponId: $coupon->id,
                eligibleSubtotal: $eligibleSubtotal,
            );
        }

        $discount = match ($coupon->type) {
            CouponType::Percentage => Money::percentOf($eligibleSubtotal, (string) $coupon->value),
            CouponType::Fixed => Money::of((string) $coupon->value),
            CouponType::FreeShipping => Money::zero(),
        };

        if ($coupon->max_discount !== null) {
            $discount = Money::min($discount, (string) $coupon->max_discount);
        }

        $discount = Money::min($discount, $eligibleSubtotal);

        if (Money::isLessThan($discount, Money::zero())) {
            $discount = Money::zero();
        }

        return new CouponDiscount(
            code: $coupon->code,
            label: $coupon->name,
            amount: $discount,
            type: $coupon->type->value,
            freeShipping: false,
            couponId: $coupon->id,
            eligibleSubtotal: $eligibleSubtotal,
        );
    }

    public function findValidCoupon(string $code): Coupon
    {
        $normalized = strtoupper(trim($code));

        if ($normalized === '') {
            throw new InvalidArgumentException('Coupon code is required.');
        }

        $coupon = Coupon::query()
            ->with(['products:id', 'categories:id', 'customers:id'])
            ->where('code', $normalized)
            ->first();

        if (! $coupon || ! $coupon->isCurrentlyValid()) {
            throw new InvalidArgumentException('This coupon is invalid or expired.');
        }

        return $coupon;
    }

    /**
     * @param  list<string>  $existingCodes
     */
    public function assertStackingAllowed(Coupon $coupon, array $existingCodes): void
    {
        $others = array_values(array_filter(
            array_map(fn ($code) => strtoupper(trim((string) $code)), $existingCodes),
            fn (string $code) => $code !== '' && $code !== $coupon->code
        ));

        if ($others === []) {
            return;
        }

        if (! $coupon->allows_stacking) {
            throw new InvalidArgumentException('This coupon cannot be combined with other coupons.');
        }

        $blocking = Coupon::query()
            ->whereIn('code', $others)
            ->where('allows_stacking', false)
            ->exists();

        if ($blocking) {
            throw new InvalidArgumentException('An applied coupon does not allow stacking with other coupons.');
        }
    }

    public function assertCustomerAllowed(Coupon $coupon, ?string $customerId): void
    {
        if (! $coupon->hasCustomerRestrictions()) {
            return;
        }

        if ($customerId === null || $customerId === '') {
            throw new InvalidArgumentException('This coupon is limited to specific customer accounts.');
        }

        $allowed = $coupon->relationLoaded('customers')
            ? $coupon->customers->contains(fn ($customer) => (string) $customer->id === (string) $customerId)
            : $coupon->customers()->whereKey($customerId)->exists();

        if (! $allowed) {
            throw new InvalidArgumentException('This coupon is not available for your account.');
        }
    }

    public function assertUsageAvailable(Coupon $coupon, ?string $customerId): void
    {
        if ($coupon->usage_limit !== null && (int) $coupon->times_used >= (int) $coupon->usage_limit) {
            throw new InvalidArgumentException('This coupon has reached its usage limit.');
        }

        if ($coupon->usage_per_customer === null) {
            return;
        }

        if ($customerId === null || $customerId === '') {
            throw new InvalidArgumentException('Sign in to use this coupon.');
        }

        $used = CouponUsage::query()
            ->where('coupon_id', $coupon->id)
            ->where('customer_id', $customerId)
            ->where('status', CouponUsageStatus::Redeemed)
            ->count();

        if ($used >= (int) $coupon->usage_per_customer) {
            throw new InvalidArgumentException('You have reached the usage limit for this coupon.');
        }
    }

    /**
     * @param  list<array{product_id: string, category_ids: list<string>, line_total: string}>  $lines
     */
    public function eligibleSubtotal(Coupon $coupon, string $cartSubtotal, array $lines): string
    {
        $hasProductRules = $coupon->hasProductRestrictions();
        $hasCategoryRules = $coupon->hasCategoryRestrictions();

        if (! $hasProductRules && ! $hasCategoryRules) {
            return Money::of($cartSubtotal);
        }

        if ($lines === []) {
            throw new InvalidArgumentException('This coupon does not apply to the items in your cart.');
        }

        $productIds = $hasProductRules
            ? $coupon->products->pluck('id')->map(fn ($id) => (string) $id)->all()
            : [];
        $categoryIds = $hasCategoryRules
            ? $coupon->categories->pluck('id')->map(fn ($id) => (string) $id)->all()
            : [];

        $eligible = Money::zero();

        foreach ($lines as $line) {
            $matchesProduct = $hasProductRules && in_array((string) $line['product_id'], $productIds, true);
            $lineCategories = array_map('strval', $line['category_ids'] ?? []);
            $matchesCategory = $hasCategoryRules && count(array_intersect($lineCategories, $categoryIds)) > 0;

            $matches = match (true) {
                $hasProductRules && $hasCategoryRules => $matchesProduct || $matchesCategory,
                $hasProductRules => $matchesProduct,
                default => $matchesCategory,
            };

            if ($matches) {
                $eligible = Money::add($eligible, Money::of($line['line_total']));
            }
        }

        if (Money::equals($eligible, Money::zero())) {
            throw new InvalidArgumentException('This coupon does not apply to the items in your cart.');
        }

        return $eligible;
    }
}
