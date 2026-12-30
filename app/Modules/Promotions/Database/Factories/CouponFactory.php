<?php

namespace App\Modules\Promotions\Database\Factories;

use App\Core\Support\Money;
use App\Modules\Promotions\Enums\CouponType;
use App\Modules\Promotions\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    public function definition(): array
    {
        return [
            'code' => Str::upper(Str::random(8)),
            'name' => 'Promo '.fake()->word(),
            'description' => fake()->optional()->sentence(),
            'type' => CouponType::Percentage,
            'value' => Money::of('10'),
            'min_subtotal' => null,
            'max_discount' => null,
            'usage_limit' => null,
            'usage_per_customer' => null,
            'times_used' => 0,
            'allows_stacking' => false,
            'is_active' => true,
            'starts_at' => null,
            'ends_at' => null,
        ];
    }

    public function fixed(string $amount = '5.0000'): static
    {
        return $this->state(fn () => [
            'type' => CouponType::Fixed,
            'value' => Money::of($amount),
        ]);
    }

    public function freeShipping(): static
    {
        return $this->state(fn () => [
            'type' => CouponType::FreeShipping,
            'value' => Money::zero(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
