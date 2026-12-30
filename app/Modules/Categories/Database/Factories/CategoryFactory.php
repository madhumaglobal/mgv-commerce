<?php

namespace App\Modules\Categories\Database\Factories;

use App\Modules\Categories\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'parent_id' => null,
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'description' => fake()->optional()->sentence(),
            'image_path' => null,
            'meta_title' => null,
            'meta_description' => null,
            'meta_keywords' => null,
            'is_active' => true,
            'sort_order' => 0,
            'path' => '',
            'depth' => 0,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Category $category) {
            if ($category->path === '') {
                $category->forceFill([
                    'path' => $category->id,
                    'depth' => 0,
                ])->save();
            }
        });
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function childOf(Category $parent): static
    {
        return $this->state(fn () => [
            'parent_id' => $parent->id,
            'depth' => $parent->depth + 1,
        ])->afterCreating(function (Category $category) use ($parent) {
            $category->forceFill([
                'path' => $parent->path.'/'.$category->id,
                'depth' => $parent->depth + 1,
            ])->save();
        });
    }
}
