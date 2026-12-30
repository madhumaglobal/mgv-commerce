<?php

namespace App\Modules\Tax\Database\Factories;

use App\Core\Support\Money;
use App\Modules\Tax\Models\TaxClass;
use App\Modules\Tax\Models\TaxRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaxRate>
 */
class TaxRateFactory extends Factory
{
    protected $model = TaxRate::class;

    public function definition(): array
    {
        return [
            'tax_class_id' => TaxClass::factory(),
            'name' => 'Standard rate',
            'country_code' => 'US',
            'state_code' => null,
            'rate' => Money::of('10'),
            'priority' => 0,
            'is_active' => true,
        ];
    }
}
