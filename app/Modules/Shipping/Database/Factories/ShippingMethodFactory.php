<?php

namespace App\Modules\Shipping\Database\Factories;

use App\Core\Support\Money;
use App\Modules\Shipping\Enums\ShippingMethodType;
use App\Modules\Shipping\Models\ShippingMethod;
use App\Modules\Shipping\Models\ShippingZone;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ShippingMethod>
 */
class ShippingMethodFactory extends Factory
{
    protected $model = ShippingMethod::class;

    public function definition(): array
    {
        $name = 'Flat '.fake()->unique()->word();

        return [
            'shipping_zone_id' => ShippingZone::factory(),
            'name' => $name,
            'code' => Str::slug($name),
            'type' => ShippingMethodType::FlatRate,
            'flat_amount' => Money::of('5.0000'),
            'free_over_amount' => null,
            'min_order_amount' => null,
            'weight_rate_per_unit' => null,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function free(): static
    {
        return $this->state(fn () => [
            'type' => ShippingMethodType::Free,
            'flat_amount' => Money::zero(),
            'name' => 'Free Shipping',
            'code' => 'free',
        ]);
    }

    public function weightBased(string $perUnit = '2.0000'): static
    {
        return $this->state(fn () => [
            'type' => ShippingMethodType::WeightBased,
            'flat_amount' => null,
            'weight_rate_per_unit' => Money::of($perUnit),
        ]);
    }
}
