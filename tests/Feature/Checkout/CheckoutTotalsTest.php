<?php

namespace Tests\Feature\Checkout;

use App\Core\Support\Money;
use App\Modules\Checkout\Contracts\CheckoutTotalsCalculatorContract;
use App\Modules\Promotions\Models\Coupon;
use App\Modules\Shipping\Data\ShippingQuoteRequest;
use App\Modules\Shipping\Enums\ShippingMethodType;
use App\Modules\Shipping\Models\ShippingMethod;
use App\Modules\Shipping\Models\ShippingZone;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Tax\Data\TaxAddress;
use App\Modules\Tax\Models\TaxClass;
use App\Modules\Tax\Models\TaxRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTotalsTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_totals_combine_tax_shipping_and_coupons(): void
    {
        app(StoreSettingsContract::class)->update([
            'tax_settings' => [
                'tax_enabled' => true,
                'prices_include_tax' => false,
                'default_tax_rate' => 0,
                'tax_label' => 'Tax',
            ],
        ]);

        $standard = TaxClass::query()->where('code', 'standard')->firstOrFail();
        TaxRate::factory()->create([
            'tax_class_id' => $standard->id,
            'country_code' => 'US',
            'rate' => Money::of('10'),
            'name' => 'US 10%',
        ]);

        $zone = ShippingZone::factory()->create();
        $zone->locations()->create(['country_code' => 'US', 'state_code' => null]);
        ShippingMethod::factory()->create([
            'shipping_zone_id' => $zone->id,
            'type' => ShippingMethodType::FlatRate,
            'flat_amount' => Money::of('5.0000'),
            'code' => 'ground',
            'name' => 'Ground',
        ]);

        Coupon::factory()->fixed('5.0000')->create(['code' => 'SAVE5']);

        $totals = $this->app->make(CheckoutTotalsCalculatorContract::class)->calculate(
            lines: [
                ['unit_price' => '40.0000', 'quantity' => 1, 'tax_class' => 'standard', 'weight' => '1'],
            ],
            couponCode: 'SAVE5',
            taxAddress: new TaxAddress('US'),
            shippingRequest: new ShippingQuoteRequest(subtotal: '0', countryCode: 'US'),
        );

        // subtotal 40, discount 5, taxable 35, tax 3.5, shipping 5 => 43.5
        $this->assertTrue(Money::equals($totals->subtotal, '40.0000'));
        $this->assertTrue(Money::equals($totals->discount, '5.0000'));
        $this->assertTrue(Money::equals($totals->tax, '3.5000'));
        $this->assertTrue(Money::equals($totals->shipping, '5.0000'));
        $this->assertTrue(Money::equals($totals->grandTotal, '43.5000'));

        $snapshot = $totals->toOrderSnapshot();
        $this->assertSame('3.5000', $snapshot['tax_total']);
        $this->assertSame('5.0000', $snapshot['shipping_total']);
        $this->assertArrayHasKey('lines', $snapshot['tax_breakdown']);
        $this->assertArrayHasKey('method_code', $snapshot['shipping_snapshot']);
    }

    public function test_free_shipping_coupon_zeros_checkout_shipping(): void
    {
        config(['mgv.shipping.flat_rate' => '9.0000', 'mgv.shipping.free_from' => '9999']);

        Coupon::factory()->freeShipping()->create(['code' => 'SHIPFREE']);

        $totals = $this->app->make(CheckoutTotalsCalculatorContract::class)->calculate(
            lines: [['unit_price' => '25.0000', 'quantity' => 1, 'tax_class' => 'standard']],
            couponCode: 'SHIPFREE',
            taxAddress: new TaxAddress('US'),
        );

        $this->assertTrue(Money::equals($totals->shipping, '0.0000'));
        $this->assertSame('coupon_free_shipping', $totals->shippingEstimate->methodCode);
    }

    public function test_tax_inclusive_checkout_does_not_double_count_tax(): void
    {
        app(StoreSettingsContract::class)->update([
            'tax_settings' => [
                'tax_enabled' => true,
                'prices_include_tax' => true,
                'default_tax_rate' => 10,
                'tax_label' => 'VAT',
            ],
        ]);

        config(['mgv.shipping.flat_rate' => '5.0000', 'mgv.shipping.free_from' => '9999']);

        $totals = $this->app->make(CheckoutTotalsCalculatorContract::class)->calculate(
            lines: [['unit_price' => '110.0000', 'quantity' => 1, 'tax_class' => 'standard']],
            taxAddress: new TaxAddress('US'),
        );

        // Inclusive price 110 embeds 10 tax; grand = 110 + 5 shipping (tax not added again).
        $this->assertTrue(Money::equals($totals->tax, '10.0000'));
        $this->assertTrue(Money::equals($totals->shipping, '5.0000'));
        $this->assertTrue(Money::equals($totals->grandTotal, '115.0000'));
        $this->assertTrue($totals->toOrderSnapshot()['prices_include_tax']);
    }
}
