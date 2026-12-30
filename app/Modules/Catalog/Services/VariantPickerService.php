<?php

namespace App\Modules\Catalog\Services;

use App\Core\Support\Money;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Contracts\InventoryStockContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Finds sellable variants for admin screens that build a list of items, such as counter sales and purchases.
 */
class VariantPickerService
{
    public const LIMIT = 12;

    public function __construct(
        private readonly InventoryStockContract $stock,
    ) {}

    /**
     * Search by name, SKU, or barcode. Exact SKU and barcode matches come first so scanners pick the right item.
     *
     * @return Collection<int, ProductVariant>
     */
    public function search(string $term, bool $publishedOnly = true): Collection
    {
        $term = trim($term);

        if ($term === '') {
            return collect();
        }

        $like = '%'.$term.'%';

        return $this->query($publishedOnly)
            ->where(fn (Builder $query) => $query
                ->where('sku', 'like', $like)
                ->orWhere('barcode', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhereHas('product', fn (Builder $product) => $product->where('name', 'like', $like)))
            ->orderByRaw('CASE WHEN sku = ? OR barcode = ? THEN 0 ELSE 1 END', [$term, $term])
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get();
    }

    /**
     * @param  list<string>  $ids
     * @return Collection<string, ProductVariant>
     */
    public function find(array $ids, bool $publishedOnly = true): Collection
    {
        return $this->query($publishedOnly)->whereKey($ids)->get()->keyBy('id');
    }

    public function label(ProductVariant $variant): string
    {
        $product = (string) $variant->product?->name;
        $name = trim((string) $variant->name);

        return $name === '' || $name === $product ? $product : "{$product} — {$name}";
    }

    /**
     * @param  Collection<array-key, ProductVariant>  $variants
     * @return list<array{variant_id: string, name: string, sku: string|null, barcode: string|null, price: string, stock: string|null, sold_by: string, unit: string|null}>
     */
    public function options(Collection $variants): array
    {
        $variants->loadMissing('product');
        $stock = $this->stock->availableQuantities($variants->pluck('id')->all());

        return $variants
            ->map(fn (ProductVariant $variant) => [
                'variant_id' => (string) $variant->id,
                'name' => $this->label($variant),
                'sku' => $variant->sku,
                'barcode' => $variant->barcode,
                'price' => $variant->shopPrice(),
                'stock' => $stock[(string) $variant->id] ?? null,
                'sold_by' => $variant->product?->sold_by?->value ?? 'piece',
                'unit' => $variant->quantityUnit(),
            ])
            ->values()
            ->all();
    }

    /**
     * Items from a rejected submission, keeping the quantity and price per unit that were entered.
     *
     * @param  array<array-key, mixed>  $items
     * @return list<array<string, mixed>>
     */
    public function previousSaleLines(array $items): array
    {
        $entered = collect($items)
            ->filter(fn ($item) => is_array($item) && is_string($item['variant_id'] ?? null))
            ->keyBy('variant_id');

        return array_map(function (array $option) use ($entered) {
            $item = $entered[$option['variant_id']];
            $unitPrice = match (true) {
                ! array_key_exists('unit_price', $item) => Money::input($option['price']),
                is_scalar($item['unit_price']) => (string) $item['unit_price'],
                default => '',
            };

            return [
                ...$option,
                'quantity' => is_scalar($item['quantity'] ?? null) ? (string) $item['quantity'] : '1',
                'unit_price' => Money::accepts($unitPrice) ? Money::input($unitPrice) : '',
            ];
        }, $this->options($this->find($entered->keys()->map(fn ($id) => (string) $id)->all())));
    }

    /**
     * @return Builder<ProductVariant>
     */
    private function query(bool $publishedOnly): Builder
    {
        return ProductVariant::query()
            ->with('product')
            ->where('is_active', true)
            ->whereHas('product', fn (Builder $product) => $publishedOnly
                ? $product->where('status', ProductStatus::Published)
                : $product->where('status', '!=', ProductStatus::Archived));
    }
}
