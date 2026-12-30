<?php

namespace App\Modules\Tax\Database\Factories;

use App\Modules\Tax\Models\TaxClass;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TaxClass>
 */
class TaxClassFactory extends Factory
{
    protected $model = TaxClass::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'code' => Str::slug($name),
            'name' => Str::title($name),
            'description' => null,
            'is_active' => true,
        ];
    }
}
