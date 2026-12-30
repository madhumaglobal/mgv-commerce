<?php

namespace App\Modules\Catalog\Database\Factories;

use App\Core\Support\Money;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'type' => ProductType::Simple,
            'sold_by' => 'piece',
            'weight_unit' => null,
            'status' => ProductStatus::Draft,
            'sku' => 'SKU-'.Str::upper(Str::random(8)),
            'barcode' => null,
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'brand_id' => null,
            'tax_class' => 'standard',
            'weight' => null,
            'length' => null,
            'width' => null,
            'height' => null,
            'is_featured' => false,
            'seo_title' => null,
            'seo_description' => null,
            'published_at' => null,
            'archived_at' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Product $product) {
            if ($product->variants()->exists()) {
                return;
            }

            ProductVariant::query()->create([
                'product_id' => $product->id,
                'sku' => $product->sku ?: 'VAR-'.Str::upper(Str::random(8)),
                'name' => $product->name,
                'regular_price' => Money::of('19.9900'),
                'sale_price' => null,
                'cost_price' => Money::of('8.5000'),
                'is_active' => true,
                'is_default' => true,
                'sort_order' => 0,
            ]);
        });
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => ProductStatus::Published,
            'published_at' => now(),
        ]);
    }

    public function variable(): static
    {
        return $this->state(fn () => ['type' => ProductType::Variable]);
    }

    public function archived(): static
    {
        return $this->state(fn () => [
            'status' => ProductStatus::Archived,
            'archived_at' => now(),
        ]);
    }
}
