<?php

namespace App\Modules\Catalog\Services\Storefront;

use App\Core\Support\Quantity;
use App\Modules\Catalog\Contracts\StockAvailabilityContract;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Contracts\InventoryStockContract;
use App\Modules\Inventory\Services\InventoryPolicy;
use Illuminate\Support\Collection;

class StockAvailabilityService implements StockAvailabilityContract
{
    public function __construct(
        private readonly InventoryStockContract $inventory,
        private readonly InventoryPolicy $policy,
    ) {}

    public function forVariant(ProductVariant $variant): array
    {
        return $this->statusForVariant(
            $variant,
            $this->policy->tracksInventory()
                ? $this->inventory->availableQuantity($variant)
                : null,
            trackedLookup: $this->policy->tracksInventory(),
        );
    }

    public function productIsAvailable(Product $product): bool
    {
        $variants = $product->relationLoaded('variants')
            ? $product->variants
            : $product->variants()->get();

        foreach ($this->forVariants($variants) as $status) {
            if ($status['available']) {
                return true;
            }
        }

        return false;
    }

    public function forVariants(Collection $variants): Collection
    {
        if ($variants->isEmpty()) {
            return collect();
        }

        $tracks = $this->policy->tracksInventory();
        $quantities = $tracks
            ? $this->inventory->availableQuantities($variants->pluck('id')->map(fn ($id) => (string) $id)->all())
            : [];

        return $variants->mapWithKeys(function (ProductVariant $variant) use ($tracks, $quantities) {
            $variantId = (string) $variant->id;
            $hasRow = array_key_exists($variantId, $quantities);

            return [
                $variant->id => $this->statusForVariant(
                    $variant,
                    $hasRow ? $quantities[$variantId] : null,
                    trackedLookup: $tracks && $hasRow,
                ),
            ];
        });
    }

    /**
     * @return array{available: bool, quantity: string|null, label: string, on_hand?: string}
     */
    private function statusForVariant(ProductVariant $variant, ?string $quantity, bool $trackedLookup): array
    {
        if (! $variant->is_active) {
            return [
                'available' => false,
                'quantity' => Quantity::zero(),
                'label' => 'Unavailable',
            ];
        }

        if (! $this->policy->tracksInventory()) {
            return [
                'available' => true,
                'quantity' => null,
                'label' => 'In stock',
            ];
        }

        // No inventory row yet — treat as untracked / unlimited for storefront.
        if (! $trackedLookup || $quantity === null) {
            return [
                'available' => true,
                'quantity' => null,
                'label' => 'In stock',
            ];
        }

        if (Quantity::isPositive($quantity)) {
            return [
                'available' => true,
                'quantity' => Quantity::of($quantity),
                'label' => ! Quantity::isLessThan((string) $this->policy->lowStockThreshold(), $quantity)
                    ? 'Low stock'
                    : 'In stock',
            ];
        }

        if ($this->policy->allowsBackorders()) {
            return [
                'available' => true,
                // Null quantity avoids hard cart caps when backorders are enabled.
                'quantity' => null,
                'label' => 'Available on backorder',
                'on_hand' => Quantity::zero(),
            ];
        }

        return [
            'available' => false,
            'quantity' => Quantity::zero(),
            'label' => 'Out of stock',
        ];
    }
}
