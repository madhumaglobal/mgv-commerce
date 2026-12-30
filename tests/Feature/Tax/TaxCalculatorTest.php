<?php

namespace Tests\Feature\Tax;

use App\Core\Support\Money;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Tax\Contracts\TaxCalculatorContract;
use App\Modules\Tax\Data\TaxAddress;
use App\Modules\Tax\Models\TaxClass;
use App\Modules\Tax\Models\TaxRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaxCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_uses_country_and_state_rates_for_tax_classes(): void
    {
        app(StoreSettingsContract::class)->update([
            'tax_settings' => [
                'tax_enabled' => true,
                'prices_include_tax' => false,
                'default_tax_rate' => 0,
                'tax_label' => 'Sales tax',
            ],
        ]);

        $standard = TaxClass::query()->where('code', 'standard')->firstOrFail();
        $reduced = TaxClass::factory()->create(['code' => 'reduced', 'name' => 'Reduced']);

        TaxRate::factory()->create([
            'tax_class_id' => $standard->id,
            'name' => 'US standard',
            'country_code' => 'US',
            'state_code' => null,
            'rate' => Money::of('8'),
        ]);
        TaxRate::factory()->create([
            'tax_class_id' => $standard->id,
            'name' => 'California',
            'country_code' => 'US',
            'state_code' => 'CA',
            'rate' => Money::of('9.2500'),
            'priority' => 10,
        ]);
        TaxRate::factory()->create([
            'tax_class_id' => $reduced->id,
            'name' => 'US reduced',
            'country_code' => 'US',
            'rate' => Money::of('5'),
        ]);

        /** @var TaxCalculatorContract $calculator */
        $calculator = $this->app->make(TaxCalculatorContract::class);

        $breakdown = $calculator->calculate([
            ['taxable_amount' => '100.0000', 'tax_class' => 'standard'],
            ['taxable_amount' => '40.0000', 'tax_class' => 'reduced'],
        ], new TaxAddress('US', 'CA'));

        // 100 * 9.25% + 40 * 5% = 9.25 + 2 = 11.25
        $this->assertTrue(Money::equals($breakdown->total, '11.2500'));
        $this->assertCount(2, $breakdown->lines);
        $this->assertSame('California', $breakdown->lines[0]->label);
        $snapshot = $breakdown->toSnapshot();
        $this->assertArrayHasKey('calculated_at', $snapshot);
        $this->assertFalse($snapshot['prices_include_tax']);
    }

    public function test_tax_inclusive_pricing_extracts_embedded_tax(): void
    {
        app(StoreSettingsContract::class)->update([
            'tax_settings' => [
                'tax_enabled' => true,
                'prices_include_tax' => true,
                'default_tax_rate' => 10,
                'tax_label' => 'VAT',
            ],
        ]);

        $breakdown = $this->app->make(TaxCalculatorContract::class)->calculate([
            ['taxable_amount' => '110.0000', 'tax_class' => 'standard'],
        ], new TaxAddress('US'));

        // 110 * 10 / 110 = 10
        $this->assertTrue(Money::equals($breakdown->total, '10.0000'));
        $this->assertTrue($breakdown->pricesIncludeTax);
    }

    public function test_falls_back_to_store_default_when_no_rate_matches(): void
    {
        app(StoreSettingsContract::class)->update([
            'tax_settings' => [
                'tax_enabled' => true,
                'prices_include_tax' => false,
                'default_tax_rate' => 7.5,
                'tax_label' => 'Tax',
            ],
        ]);

        $breakdown = $this->app->make(TaxCalculatorContract::class)->calculate([
            ['taxable_amount' => '200.0000', 'tax_class' => 'standard'],
        ], new TaxAddress('DE'));

        $this->assertTrue(Money::equals($breakdown->total, '15.0000'));
    }

    public function test_disabled_tax_returns_zero(): void
    {
        app(StoreSettingsContract::class)->update([
            'tax_settings' => [
                'tax_enabled' => false,
                'prices_include_tax' => false,
                'default_tax_rate' => 20,
                'tax_label' => 'Tax',
            ],
        ]);

        $breakdown = $this->app->make(TaxCalculatorContract::class)->calculate([
            ['taxable_amount' => '50.0000', 'tax_class' => 'standard'],
        ], new TaxAddress('US'));

        $this->assertTrue(Money::equals($breakdown->total, '0.0000'));
        $this->assertFalse($breakdown->enabled);
    }
}
