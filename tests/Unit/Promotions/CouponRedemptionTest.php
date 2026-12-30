<?php

namespace Tests\Unit\Promotions;

use App\Core\Support\Money;
use App\Modules\Customers\Models\Customer;
use App\Modules\Promotions\Contracts\CouponRedemptionContract;
use App\Modules\Promotions\Contracts\CouponReportContract;
use App\Modules\Promotions\Data\CouponApplicationContext;
use App\Modules\Promotions\Enums\CouponUsageStatus;
use App\Modules\Promotions\Models\Coupon;
use App\Modules\Promotions\Models\CouponUsage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class CouponRedemptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_redeem_increments_usage_and_release_restores_capacity(): void
    {
        $customer = Customer::factory()->create();
        $coupon = Coupon::factory()->fixed('5.0000')->create([
            'code' => 'ONCE',
            'usage_limit' => 1,
            'usage_per_customer' => 1,
        ]);

        /** @var CouponRedemptionContract $redemptions */
        $redemptions = $this->app->make(CouponRedemptionContract::class);

        $usage = $redemptions->redeem(
            'ONCE',
            '20.0000',
            new CouponApplicationContext(customerId: (string) $customer->id),
            orderId: 'order-1',
        );

        $this->assertSame(CouponUsageStatus::Redeemed, $usage->status);
        $this->assertTrue(Money::equals((string) $usage->discount_amount, '5.0000'));
        $this->assertSame(1, $coupon->fresh()->times_used);

        $this->expectException(InvalidArgumentException::class);
        $redemptions->redeem(
            'ONCE',
            '20.0000',
            new CouponApplicationContext(customerId: (string) $customer->id),
            orderId: 'order-2',
        );
    }

    public function test_release_supports_refunds_and_reporting(): void
    {
        $customer = Customer::factory()->create();
        $coupon = Coupon::factory()->create([
            'code' => 'REFUNDME',
            'usage_limit' => 5,
        ]);

        /** @var CouponRedemptionContract $redemptions */
        $redemptions = $this->app->make(CouponRedemptionContract::class);

        $usage = $redemptions->redeem(
            'REFUNDME',
            '40.0000',
            new CouponApplicationContext(customerId: (string) $customer->id),
            orderId: 'ord-9',
        );

        $released = $redemptions->release($usage);
        $this->assertSame(CouponUsageStatus::Released, $released->status);
        $this->assertSame(0, $coupon->fresh()->times_used);

        /** @var CouponReportContract $reports */
        $reports = $this->app->make(CouponReportContract::class);
        $summary = $reports->summary($coupon->fresh());

        $this->assertSame(0, $summary['times_used']);
        $this->assertSame(0, $summary['redeemed']);
        $this->assertSame(1, $summary['released']);
        $this->assertSame(5, $summary['remaining']);
    }

    public function test_concurrent_style_limit_check_rejects_when_exhausted(): void
    {
        $coupon = Coupon::factory()->create([
            'code' => 'LIMIT1',
            'usage_limit' => 1,
            'times_used' => 1,
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('usage limit');

        $this->app->make(CouponRedemptionContract::class)->redeem('LIMIT1', '10.0000');
    }

    public function test_idempotent_release_does_not_double_decrement(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'SAFE', 'times_used' => 1]);
        $usage = CouponUsage::query()->create([
            'coupon_id' => $coupon->id,
            'discount_amount' => Money::of('3'),
            'free_shipping' => false,
            'status' => CouponUsageStatus::Redeemed,
            'redeemed_at' => now(),
        ]);

        $redemptions = $this->app->make(CouponRedemptionContract::class);
        $redemptions->release($usage);
        $redemptions->release($usage->fresh());

        $this->assertSame(0, $coupon->fresh()->times_used);
    }
}
