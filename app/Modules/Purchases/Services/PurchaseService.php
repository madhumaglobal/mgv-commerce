<?php

namespace App\Modules\Purchases\Services;

use App\Core\Support\Money;
use App\Core\Support\Quantity;
use App\Modules\Catalog\Services\VariantPickerService;
use App\Modules\Inventory\Contracts\InventoryAdjustmentContract;
use App\Modules\Inventory\Contracts\InventoryStockContract;
use App\Modules\Inventory\Exceptions\InventoryException;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Purchases\Enums\PurchaseStatus;
use App\Modules\Purchases\Exceptions\PurchaseException;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchaseItem;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchaseService
{
    public function __construct(
        private readonly VariantPickerService $variants,
        private readonly InventoryAdjustmentContract $inventory,
        private readonly InventoryStockContract $stock,
        private readonly StoreSettingsContract $settings,
        private readonly SupplierService $suppliers,
    ) {}

    /**
     * Save a purchase and add its items to stock. Submitting the same entry key twice returns the first purchase.
     *
     * @param  array{entry_key: string, items: list<array{variant_id: string, quantity: int|string, unit_cost: string}>, purchased_on: string, supplier_id?: string|null, supplier_phone?: string|null, supplier_name?: string|null, supplier_email?: string|null, supplier_tax_number?: string|null, supplier_address?: string|null, reference?: string|null, notes?: string|null, update_cost?: bool}  $payload
     */
    public function receive(array $payload, ?string $adminId = null): Purchase
    {
        $existing = Purchase::query()->where('entry_key', $payload['entry_key'])->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($payload, $adminId) {
            $variants = $this->variants->find(array_column($payload['items'], 'variant_id'), publishedOnly: false);
            $supplier = $this->suppliers->resolveForPurchase($payload);

            $purchase = Purchase::query()->create([
                'number' => $this->nextNumber(),
                'entry_key' => $payload['entry_key'],
                'supplier_id' => $supplier?->id,
                'supplier_name' => $supplier?->name,
                'reference' => $payload['reference'] ?? null,
                'purchased_on' => $payload['purchased_on'],
                'status' => PurchaseStatus::Received,
                'currency' => $this->settings->current()->currency,
                'notes' => $payload['notes'] ?? null,
                'created_by' => $adminId,
            ]);

            $total = Money::zero();

            foreach ($payload['items'] as $item) {
                $variant = $variants->get($item['variant_id'])
                    ?? throw new PurchaseException('One of the items is no longer available. Remove it and try again.');
                try {
                    $quantity = $variant->normalizedQuantity($item['quantity']);
                } catch (\InvalidArgumentException $exception) {
                    throw new PurchaseException($exception->getMessage(), 0, $exception);
                }
                $unitCost = Money::of((string) $item['unit_cost']);
                $lineTotal = Money::multiply($unitCost, $quantity);
                $total = Money::add($total, $lineTotal);

                $purchase->items()->create([
                    'product_variant_id' => $variant->id,
                    'name' => $this->variants->label($variant),
                    'sku' => $variant->sku,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'line_total' => $lineTotal,
                ]);

                $this->inventory->adjust($variant, [
                    'delta' => $quantity,
                    'reason' => 'Purchase '.$purchase->number,
                    'actor_type' => 'admin',
                    'actor_id' => $adminId,
                ]);

                if ($payload['update_cost'] ?? false) {
                    $variant->update(['cost_price' => $unitCost]);
                }
            }

            $purchase->update(['total' => $total]);

            return $purchase;
        });
    }

    /**
     * Cancel a purchase and take its items back out of stock. Refused when some of the stock is already sold or reserved.
     */
    public function cancel(Purchase $purchase, ?string $adminId = null): Purchase
    {
        try {
            return DB::transaction(function () use ($purchase, $adminId) {
                $locked = Purchase::query()->whereKey($purchase->id)->lockForUpdate()->firstOrFail();

                if ($locked->status === PurchaseStatus::Cancelled) {
                    return $locked;
                }

                foreach ($locked->items()->whereNotNull('product_variant_id')->get() as $item) {
                    $this->returnStock($locked, $item, $adminId);
                }

                $locked->update(['status' => PurchaseStatus::Cancelled, 'cancelled_at' => now()]);

                return $locked;
            });
        } catch (InventoryException $exception) {
            throw new PurchaseException($exception->getMessage(), 0, $exception);
        }
    }

    private function returnStock(Purchase $purchase, PurchaseItem $item, ?string $adminId): void
    {
        $stock = $this->stock->itemForVariant($item->product_variant_id);
        $available = $stock
            ? InventoryItem::query()->whereKey($stock->id)->lockForUpdate()->firstOrFail()->availableQuantity()
            : Quantity::zero();

        if (Quantity::isLessThan($available, $item->quantity)) {
            throw new PurchaseException('Cannot cancel: only '.Quantity::format($available).' of "'.$item->name.'" left in stock, and this purchase added '.Quantity::format($item->quantity).'.');
        }

        $this->inventory->adjust($item->product_variant_id, [
            'delta' => Quantity::subtract('0', $item->quantity),
            'reason' => 'Cancelled purchase '.$purchase->number,
            'actor_type' => 'admin',
            'actor_id' => $adminId,
        ]);
    }

    private function nextNumber(): string
    {
        do {
            $number = 'PUR-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (Purchase::query()->where('number', $number)->exists());

        return $number;
    }
}
