<?php

namespace App\Modules\Catalog\Database\Factories;

use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AttributeValue>
 */
class AttributeValueFactory extends Factory
{
    protected $model = AttributeValue::class;

    public function definition(): array
    {
        $label = fake()->unique()->word();

        return [
            'attribute_id' => Attribute::factory(),
            'label' => Str::title($label),
            'value' => Str::slug($label),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
