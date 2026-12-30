<?php

namespace App\Modules\Inventory\Database\Factories;

use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryItem>
 */
class InventoryItemFactory extends Factory
{
    protected $model = InventoryItem::class;

    public function definition(): array
    {
        return [
            'inventory_location_id' => InventoryLocation::factory()->default(),
            'product_variant_id' => ProductVariant::factory(),
            'product_id' => null,
            'sku' => null,
            'stock_reference' => null,
            'on_hand' => 10,
            'reserved' => 0,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (InventoryItem $item) {
            if ($item->product_variant_id && (! $item->sku || ! $item->product_id)) {
                $variant = ProductVariant::query()->find($item->product_variant_id);
                if ($variant) {
                    $item->sku ??= $variant->sku;
                    $item->product_id ??= $variant->product_id;
                    $item->stock_reference ??= $variant->stock_reference;
                }
            }
        })->afterCreating(function (InventoryItem $item) {
            if ($item->sku && $item->product_id) {
                return;
            }

            $variant = ProductVariant::query()->find($item->product_variant_id);
            if (! $variant) {
                return;
            }

            $item->forceFill([
                'sku' => $item->sku ?: $variant->sku,
                'product_id' => $item->product_id ?: $variant->product_id,
                'stock_reference' => $item->stock_reference ?: $variant->stock_reference,
            ])->save();
        });
    }

    public function forVariant(ProductVariant $variant): static
    {
        return $this->state(fn () => [
            'product_variant_id' => $variant->id,
            'product_id' => $variant->product_id,
            'sku' => $variant->sku,
            'stock_reference' => $variant->stock_reference,
        ]);
    }
}
