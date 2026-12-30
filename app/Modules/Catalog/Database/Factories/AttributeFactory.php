<?php

namespace App\Modules\Catalog\Database\Factories;

use App\Modules\Catalog\Enums\AttributeType;
use App\Modules\Catalog\Models\Attribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Attribute>
 */
class AttributeFactory extends Factory
{
    protected $model = Attribute::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);
        $code = Str::snake($name).'_'.Str::lower(Str::random(3));

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'code' => $code,
            'type' => AttributeType::Text,
            'description' => null,
            'is_filterable' => true,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function type(AttributeType $type): static
    {
        return $this->state(fn () => ['type' => $type]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
