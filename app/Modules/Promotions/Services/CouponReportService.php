<?php

namespace App\Modules\Promotions\Services;

use App\Core\Support\Money;
use App\Modules\Promotions\Contracts\CouponReportContract;
use App\Modules\Promotions\Enums\CouponUsageStatus;
use App\Modules\Promotions\Models\Coupon;
use App\Modules\Promotions\Models\CouponUsage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CouponReportService implements CouponReportContract
{
    public function summary(Coupon $coupon): array
    {
        $redeemed = CouponUsage::query()
            ->where('coupon_id', $coupon->id)
            ->where('status', CouponUsageStatus::Redeemed);

        $releasedCount = CouponUsage::query()
            ->where('coupon_id', $coupon->id)
            ->where('status', CouponUsageStatus::Released)
            ->count();

        $totalDiscount = (clone $redeemed)->sum('discount_amount');
        $freeShipping = (clone $redeemed)->where('free_shipping', true)->count();
        $redeemedCount = (clone $redeemed)->count();

        return [
            'times_used' => (int) $coupon->times_used,
            'redeemed' => $redeemedCount,
            'released' => $releasedCount,
            'remaining' => $coupon->remainingUses(),
            'total_discount' => Money::of((string) ($totalDiscount ?: '0')),
            'free_shipping_redemptions' => $freeShipping,
        ];
    }

    public function usages(Coupon $coupon, int $perPage = 25): LengthAwarePaginator
    {
        return CouponUsage::query()
            ->with('customer:id,name,email')
            ->where('coupon_id', $coupon->id)
            ->orderByDesc('redeemed_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
