<?php

namespace App\Modules\Catalog\Database\Factories;

use App\Core\Support\Money;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => 'VAR-'.Str::upper(Str::random(8)),
            'barcode' => null,
            'name' => fake()->words(2, true),
            'regular_price' => Money::of(sprintf('%d.%02d', fake()->numberBetween(5, 199), fake()->numberBetween(0, 99))),
            'sale_price' => null,
            'cost_price' => Money::of(sprintf('%d.%02d', fake()->numberBetween(1, 50), fake()->numberBetween(0, 99))),
            'stock_reference' => null,
            'is_active' => true,
            'is_default' => false,
            'sort_order' => 0,
        ];
    }
}
