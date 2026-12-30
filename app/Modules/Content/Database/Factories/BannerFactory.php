<?php

namespace App\Modules\Content\Database\Factories;

use App\Modules\Content\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    protected $model = Banner::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'title' => fake()->sentence(4),
            'subtitle' => fake()->sentence(8),
            'image_path' => null,
            'link_url' => '/products',
            'link_label' => 'Shop now',
            'is_published' => false,
            'sort_order' => 0,
            'starts_at' => null,
            'ends_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['is_published' => true]);
    }
}
