<?php

namespace Tests\Feature\Shipping;

use App\Core\Support\Money;
use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Contracts\ShippingEstimateContract;
use App\Modules\Shipping\Data\ShippingQuoteRequest;
use App\Modules\Shipping\Enums\ShipmentStatus;
use App\Modules\Shipping\Enums\ShippingMethodType;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Models\ShippingMethod;
use App\Modules\Shipping\Models\ShippingZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShippingQuoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_quotes_flat_free_and_weight_based_methods_for_zone(): void
    {
        $zone = ShippingZone::factory()->create(['name' => 'Domestic']);
        $zone->locations()->create(['country_code' => 'US', 'state_code' => null]);

        ShippingMethod::factory()->create([
            'shipping_zone_id' => $zone->id,
            'name' => 'Standard',
            'code' => 'standard',
            'type' => ShippingMethodType::FlatRate,
            'flat_amount' => Money::of('7.0000'),
            'min_order_amount' => Money::of('10.0000'),
            'free_over_amount' => Money::of('100.0000'),
        ]);

        ShippingMethod::factory()->free()->create([
            'shipping_zone_id' => $zone->id,
            'min_order_amount' => Money::of('50.0000'),
        ]);

        $weight = ShippingMethod::factory()->weightBased('3.0000')->create([
            'shipping_zone_id' => $zone->id,
            'name' => 'By weight',
            'code' => 'weight',
        ]);
        $weight->weightRates()->create([
            'min_weight' => Money::of('0'),
            'max_weight' => Money::of('2'),
            'amount' => Money::of('4.0000'),
        ]);

        /** @var ShippingEstimateContract $shipping */
        $shipping = $this->app->make(ShippingEstimateContract::class);

        $methods = $shipping->availableMethods(new ShippingQuoteRequest(
            subtotal: '60.0000',
            countryCode: 'US',
            weight: '1.5000',
        ));

        $this->assertNotEmpty($methods);
        $codes = array_map(fn ($m) => $m->methodCode, $methods);
        $this->assertContains('standard', $codes);
        $this->assertContains('free', $codes);
        $this->assertContains('weight', $codes);

        $weightQuote = $shipping->estimate(new ShippingQuoteRequest(
            subtotal: '60.0000',
            countryCode: 'US',
            weight: '1.5000',
            methodId: $weight->id,
        ));
        $this->assertTrue(Money::equals($weightQuote->amount, '4.0000'));

        $freeOver = $shipping->estimate(new ShippingQuoteRequest(
            subtotal: '120.0000',
            countryCode: 'US',
            methodId: ShippingMethod::query()->where('code', 'standard')->value('id'),
        ));
        $this->assertTrue(Money::equals($freeOver->amount, '0.0000'));
        $this->assertSame('Free shipping', $freeOver->label);
    }

    public function test_falls_back_to_legacy_flat_rate_without_zones(): void
    {
        config([
            'mgv.shipping.flat_rate' => '6.5000',
            'mgv.shipping.free_from' => '9999',
        ]);

        $estimate = $this->app->make(ShippingEstimateContract::class)->estimate(
            new ShippingQuoteRequest(subtotal: '20.0000', countryCode: 'US')
        );

        $this->assertTrue(Money::equals($estimate->amount, '6.5000'));
        $this->assertSame('legacy_flat', $estimate->methodCode);
    }

    public function test_respects_country_and_state_zone_restrictions(): void
    {
        $ca = ShippingZone::factory()->create(['name' => 'California']);
        $ca->locations()->create(['country_code' => 'US', 'state_code' => 'CA']);
        ShippingMethod::factory()->create([
            'shipping_zone_id' => $ca->id,
            'code' => 'ca_only',
            'type' => ShippingMethodType::FlatRate,
            'flat_amount' => Money::of('8.0000'),
        ]);

        $shipping = $this->app->make(ShippingEstimateContract::class);

        $caMethods = $shipping->availableMethods(new ShippingQuoteRequest(
            subtotal: '30.0000',
            countryCode: 'US',
            stateCode: 'CA',
        ));
        $this->assertContains('ca_only', array_map(fn ($m) => $m->methodCode, $caMethods));

        $txMethods = $shipping->availableMethods(new ShippingQuoteRequest(
            subtotal: '30.0000',
            countryCode: 'US',
            stateCode: 'TX',
        ));
        $this->assertNotContains('ca_only', array_map(fn ($m) => $m->methodCode, $txMethods));
    }

    public function test_shipment_can_store_tracking_number_and_status(): void
    {
        $order = Order::factory()->create();
        $shipment = Shipment::query()->create([
            'order_id' => $order->id,
            'method_name' => 'Standard',
            'amount' => Money::of('7.0000'),
            'status' => ShipmentStatus::Pending,
        ]);

        $shipment->forceFill([
            'tracking_number' => '1Z999',
            'status' => ShipmentStatus::Shipped,
            'shipped_at' => now(),
        ])->save();

        $this->assertSame('1Z999', $shipment->fresh()->tracking_number);
        $this->assertSame(ShipmentStatus::Shipped, $shipment->fresh()->status);
    }
}
