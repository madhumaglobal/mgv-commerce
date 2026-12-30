<?php

namespace App\Modules\Catalog\Database\Factories;

use App\Modules\Catalog\Models\WeightUnit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WeightUnit>
 */
class WeightUnitFactory extends Factory
{
    protected $model = WeightUnit::class;

    public function definition(): array
    {
        $name = fake()->unique()->word();
        $code = Str::slug($name).'-'.Str::lower(Str::random(4));

        return [
            'code' => $code,
            'name' => Str::title($name),
            'symbol' => $code,
            'kg_factor' => '1.000000',
            'is_system' => false,
            'is_active' => true,
            'sort_order' => 50,
        ];
    }
}
