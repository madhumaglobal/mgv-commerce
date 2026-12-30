<?php

namespace App\Modules\Catalog\Services;

use App\Core\Support\Money;
use App\Modules\Catalog\Models\AttributeValue;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductVariantGenerator
{
    public function __construct(
        private readonly SkuGenerator $skus,
    ) {}

    /**
     * @param  list<array{attribute_id: string, attribute_value_ids: list<string>}>  $axes
     * @param  array<string, mixed>  $defaults
     * @return list<ProductVariant>
     */
    public function generate(Product $product, array $axes, array $defaults = []): array
    {
        if ($axes === []) {
            throw ValidationException::withMessages([
                'axes' => 'Select at least one attribute axis to generate variants.',
            ]);
        }

        $normalized = [];
        foreach ($axes as $axis) {
            $attributeId = (string) ($axis['attribute_id'] ?? '');
            $valueIds = array_values(array_unique(array_filter(array_map('strval', $axis['attribute_value_ids'] ?? []))));

            if ($attributeId === '' || $valueIds === []) {
                continue;
            }

            $values = AttributeValue::query()
                ->where('attribute_id', $attributeId)
                ->whereIn('id', $valueIds)
                ->ordered()
                ->get();

            if ($values->count() !== count($valueIds)) {
                throw ValidationException::withMessages([
                    'axes' => 'One or more attribute values are invalid for variant generation.',
                ]);
            }

            $normalized[] = $values;
        }

        if ($normalized === []) {
            throw ValidationException::withMessages([
                'axes' => 'Select at least one attribute value to generate variants.',
            ]);
        }

        $combinations = $this->cartesian($normalized);
        $regular = Money::of((string) ($defaults['regular_price'] ?? '0.0000'));
        $sale = Money::normalize(isset($defaults['sale_price']) ? (string) $defaults['sale_price'] : null);
        $cost = Money::normalize(isset($defaults['cost_price']) ? (string) $defaults['cost_price'] : null);

        return DB::transaction(function () use ($product, $combinations, $regular, $sale, $cost, $defaults) {
            $created = [];
            $sort = (int) $product->variants()->max('sort_order');

            foreach ($combinations as $combo) {
                /** @var Collection<int, AttributeValue> $combo */
                $signature = $combo->pluck('id')->sort()->values()->implode('|');
                if ($this->combinationExists($product, $combo)) {
                    continue;
                }

                $labels = $combo->pluck('label')->implode(' / ');
                $skuSeed = ($product->sku ?: Str::slug($product->name)).'-'.$combo->pluck('value')->implode('-');

                $variant = $product->variants()->create([
                    'sku' => $this->skus->unique($skuSeed),
                    'name' => $labels,
                    'regular_price' => $regular,
                    'sale_price' => $sale,
                    'cost_price' => $cost,
                    'stock_reference' => $defaults['stock_reference'] ?? null,
                    'is_active' => true,
                    'is_default' => false,
                    'sort_order' => ++$sort,
                ]);

                foreach ($combo as $value) {
                    DB::table('product_variant_attribute_values')->insert([
                        'product_variant_id' => $variant->id,
                        'attribute_id' => $value->attribute_id,
                        'attribute_value_id' => $value->id,
                    ]);
                }

                $created[] = $variant;
                unset($signature);
            }

            if (! $product->variants()->where('is_default', true)->exists()) {
                $first = $product->variants()->orderBy('sort_order')->first();
                $first?->update(['is_default' => true]);
            }

            return $created;
        });
    }

    /**
     * @param  list<Collection<int, AttributeValue>>  $sets
     * @return list<Collection<int, AttributeValue>>
     */
    private function cartesian(array $sets): array
    {
        $result = [collect()];

        foreach ($sets as $set) {
            $append = [];
            foreach ($result as $prefix) {
                foreach ($set as $item) {
                    $append[] = collect($prefix->all())->push($item);
                }
            }
            $result = $append;
        }

        return $result;
    }

    /**
     * @param  Collection<int, AttributeValue>  $combo
     */
    private function combinationExists(Product $product, Collection $combo): bool
    {
        $wanted = $combo->pluck('id')->sort()->values()->all();

        foreach ($product->variants()->with('attributeValues')->get() as $variant) {
            $existing = $variant->attributeValues->pluck('id')->sort()->values()->all();
            if ($existing === $wanted) {
                return true;
            }
        }

        return false;
    }
}
