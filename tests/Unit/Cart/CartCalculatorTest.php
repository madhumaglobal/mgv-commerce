<?php

namespace Tests\Unit\Cart;

use App\Core\Support\Money;
use App\Modules\Cart\Services\CartCalculator;
use App\Modules\Promotions\Enums\CouponType;
use App\Modules\Promotions\Models\Coupon;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculates_subtotal_discount_tax_shipping_and_grand_total(): void
    {
        config([
            'mgv.shipping.flat_rate' => '5.0000',
            'mgv.shipping.free_from' => '100.0000',
        ]);

        app(StoreSettingsContract::class)->update([
            'tax_settings' => [
                'tax_enabled' => true,
                'prices_include_tax' => false,
                'default_tax_rate' => 10,
                'tax_label' => 'VAT',
            ],
        ]);

        Coupon::factory()->create([
            'code' => 'TENOFF',
            'type' => CouponType::Percentage,
            'value' => Money::of('10'),
            'is_active' => true,
        ]);

        /** @var CartCalculator $calculator */
        $calculator = $this->app->make(CartCalculator::class);

        $result = $calculator->calculate([
            ['unit_price' => '20.0000', 'quantity' => 2],
            ['unit_price' => '10.0000', 'quantity' => 1],
        ], 'TENOFF');

        // subtotal 50, discount 5, taxable 45, tax 4.5, shipping 5 => 54.5
        $this->assertTrue(Money::equals($result['subtotal'], '50.0000'));
        $this->assertTrue(Money::equals($result['discount'], '5.0000'));
        $this->assertTrue(Money::equals($result['tax'], '4.5000'));
        $this->assertTrue(Money::equals($result['shipping'], '5.0000'));
        $this->assertTrue(Money::equals($result['grand_total'], '54.5000'));
        $this->assertSame('TENOFF', $result['coupon']['code']);
        $this->assertNull($result['coupon_error']);
    }

    public function test_invalid_coupon_returns_error_without_discount(): void
    {
        /** @var CartCalculator $calculator */
        $calculator = $this->app->make(CartCalculator::class);

        $result = $calculator->calculate([
            ['unit_price' => '10.0000', 'quantity' => 1],
        ], 'NOPE');

        $this->assertTrue(Money::equals($result['discount'], '0.0000'));
        $this->assertNotNull($result['coupon_error']);
        $this->assertNull($result['coupon']);
    }

    public function test_free_shipping_threshold_is_honored(): void
    {
        config([
            'mgv.shipping.flat_rate' => '5.0000',
            'mgv.shipping.free_from' => '50.0000',
        ]);

        /** @var CartCalculator $calculator */
        $calculator = $this->app->make(CartCalculator::class);

        $result = $calculator->calculate([
            ['unit_price' => '50.0000', 'quantity' => 1],
        ], null);

        $this->assertTrue(Money::equals($result['shipping'], '0.0000'));
        $this->assertSame('Free shipping', $result['shipping_label']);
    }
}
