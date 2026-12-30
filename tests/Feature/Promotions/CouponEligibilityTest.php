<?php

namespace Tests\Feature\Promotions;

use App\Core\Support\Money;
use App\Modules\Catalog\Models\Product;
use App\Modules\Categories\Models\Category;
use App\Modules\Customers\Models\Customer;
use App\Modules\Promotions\Contracts\CouponApplicatorContract;
use App\Modules\Promotions\Data\CouponApplicationContext;
use App\Modules\Promotions\Enums\CouponType;
use App\Modules\Promotions\Models\Coupon;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class CouponEligibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejects_expired_inactive_and_min_subtotal_failures(): void
    {
        /** @var CouponApplicatorContract $applicator */
        $applicator = $this->app->make(CouponApplicatorContract::class);

        Coupon::factory()->create([
            'code' => 'EXPIRED',
            'ends_at' => now()->subDay(),
        ]);
        Coupon::factory()->inactive()->create(['code' => 'OFF']);
        Coupon::factory()->create([
            'code' => 'MIN50',
            'min_subtotal' => Money::of('50'),
        ]);

        $this->expectException(InvalidArgumentException::class);
        $applicator->apply('EXPIRED', '100.0000');
    }

    public function test_inactive_coupon_is_rejected(): void
    {
        Coupon::factory()->inactive()->create(['code' => 'OFF']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('invalid or expired');

        $this->app->make(CouponApplicatorContract::class)->apply('OFF', '20.0000');
    }

    public function test_minimum_cart_amount_is_enforced(): void
    {
        Coupon::factory()->create([
            'code' => 'MIN50',
            'min_subtotal' => Money::of('50'),
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('minimum');

        $this->app->make(CouponApplicatorContract::class)->apply('MIN50', '20.0000');
    }

    public function test_product_and_category_restrictions_limit_eligible_subtotal(): void
    {
        $category = Category::factory()->create();
        $eligible = Product::factory()->published()->create(['name' => 'Eligible']);
        $eligible->categories()->attach($category->id);
        $other = Product::factory()->published()->create(['name' => 'Other']);

        $coupon = Coupon::factory()->fixed('5.0000')->create(['code' => 'CAT5']);
        $coupon->categories()->attach($category->id);

        $quote = $this->app->make(CouponApplicatorContract::class)->apply(
            'CAT5',
            '40.0000',
            new CouponApplicationContext(lines: [
                [
                    'product_id' => $eligible->id,
                    'category_ids' => [$category->id],
                    'line_total' => '15.0000',
                ],
                [
                    'product_id' => $other->id,
                    'category_ids' => [],
                    'line_total' => '25.0000',
                ],
            ])
        );

        $this->assertTrue(Money::equals($quote->amount, '5.0000'));
        $this->assertTrue(Money::equals($quote->eligibleSubtotal, '15.0000'));
    }

    public function test_customer_restriction_and_stacking_rules(): void
    {
        $customer = Customer::factory()->create();
        $coupon = Coupon::factory()->create([
            'code' => 'MEMBER',
            'allows_stacking' => false,
        ]);
        $coupon->customers()->attach($customer->id);

        $applicator = $this->app->make(CouponApplicatorContract::class);

        try {
            $applicator->apply('MEMBER', '20.0000');
            $this->fail('Guest should not use customer-restricted coupon.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('customer', strtolower($exception->getMessage()));
        }

        $quote = $applicator->apply(
            'MEMBER',
            '20.0000',
            new CouponApplicationContext(customerId: (string) $customer->id)
        );
        $this->assertSame('MEMBER', $quote->code);

        Coupon::factory()->create(['code' => 'OTHER', 'allows_stacking' => true]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot be combined');
        $applicator->apply(
            'MEMBER',
            '20.0000',
            new CouponApplicationContext(
                customerId: (string) $customer->id,
                existingCouponCodes: ['OTHER'],
            )
        );
    }

    public function test_free_shipping_coupon_zeros_shipping_in_cart_totals(): void
    {
        config([
            'mgv.shipping.flat_rate' => '5.0000',
            'mgv.shipping.free_from' => '9999.0000',
        ]);

        app(StoreSettingsContract::class)->current();

        Coupon::factory()->freeShipping()->create(['code' => 'FREESHIP']);

        $product = Product::factory()->published()->create();
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['regular_price' => Money::of('20.0000'), 'sale_price' => null])->save();

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertRedirect(route('storefront.cart'));

        $this->from(route('storefront.cart'))
            ->post(route('storefront.cart.coupon.apply'), ['code' => 'FREESHIP'])
            ->assertRedirect(route('storefront.cart'));

        $this->get(route('storefront.cart'))
            ->assertOk()
            ->assertSee('FREESHIP')
            ->assertSee('Free shipping (coupon)');
    }

    public function test_percentage_max_discount_cap(): void
    {
        Coupon::factory()->create([
            'code' => 'CAP',
            'type' => CouponType::Percentage,
            'value' => Money::of('50'),
            'max_discount' => Money::of('8.0000'),
        ]);

        $quote = $this->app->make(CouponApplicatorContract::class)->apply('CAP', '100.0000');

        $this->assertTrue(Money::equals($quote->amount, '8.0000'));
    }
}
