<?php

namespace App\Modules\Inventory\Database\Factories;

use App\Modules\Inventory\Models\InventoryLocation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<InventoryLocation>
 */
class InventoryLocationFactory extends Factory
{
    protected $model = InventoryLocation::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'code' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'name' => Str::title($name),
            'is_default' => false,
            'is_active' => true,
            'meta' => null,
        ];
    }

    public function default(): static
    {
        return $this->state(fn () => [
            'code' => InventoryLocation::DEFAULT_CODE,
            'name' => 'Default warehouse',
            'is_default' => true,
            'is_active' => true,
        ]);
    }
}
