<?php

namespace Tests\Feature\Orders;

use App\Core\Support\Money;
use App\Modules\Orders\Models\Order;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Tax\Contracts\TaxCalculatorContract;
use App\Modules\Tax\Data\TaxAddress;
use App\Modules\Tax\Models\TaxClass;
use App\Modules\Tax\Models\TaxRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTaxSnapshotTest extends TestCase
{
    use RefreshDatabase;

    public function test_historical_order_tax_is_not_recalculated_from_current_rates(): void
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
            'name' => 'Original 10%',
        ]);

        $live = $this->app->make(TaxCalculatorContract::class)->calculate([
            ['taxable_amount' => '100.0000', 'tax_class' => 'standard'],
        ], new TaxAddress('US'));

        $order = Order::factory()->create([
            'subtotal' => Money::of('100.0000'),
            'tax_total' => $live->total,
            'tax_breakdown' => $live->toSnapshot(),
            'shipping_total' => Money::of('5.0000'),
            'shipping_snapshot' => [
                'amount' => '5.0000',
                'label' => 'Flat rate shipping',
                'method_code' => 'flat',
                'calculated_at' => now()->toIso8601String(),
            ],
            'grand_total' => Money::add('100.0000', $live->total, '5.0000'),
        ]);

        // Change live configuration after the order was placed.
        TaxRate::query()->where('name', 'Original 10%')->update(['rate' => Money::of('25')]);
        app(StoreSettingsContract::class)->update([
            'tax_settings' => [
                'tax_enabled' => true,
                'prices_include_tax' => false,
                'default_tax_rate' => 25,
                'tax_label' => 'Tax',
            ],
        ]);

        $recalculated = $this->app->make(TaxCalculatorContract::class)->calculate([
            ['taxable_amount' => '100.0000', 'tax_class' => 'standard'],
        ], new TaxAddress('US'));

        $this->assertTrue(Money::equals($recalculated->total, '25.0000'));
        $this->assertTrue(Money::equals($order->fresh()->snapshottedTaxTotal(), '10.0000'));
        $this->assertTrue(Money::equals((string) $order->fresh()->tax_total, '10.0000'));
        $this->assertSame('Original 10%', $order->fresh()->tax_breakdown['lines'][0]['label']);
        $this->assertSame('5.0000', $order->fresh()->shipping_snapshot['amount']);
    }
}
