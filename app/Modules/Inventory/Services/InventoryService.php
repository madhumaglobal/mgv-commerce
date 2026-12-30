<?php

namespace App\Modules\Inventory\Services;

use App\Core\Support\Quantity;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Contracts\InventoryAdjustmentContract;
use App\Modules\Inventory\Contracts\InventoryFulfillmentContract;
use App\Modules\Inventory\Contracts\InventoryLocationResolverContract;
use App\Modules\Inventory\Contracts\InventoryStockContract;
use App\Modules\Inventory\Enums\InventoryMovementType;
use App\Modules\Inventory\Enums\ReservationStatus;
use App\Modules\Inventory\Enums\StockReductionPolicy;
use App\Modules\Inventory\Exceptions\InventoryException;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\InventoryReservation;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryService implements InventoryAdjustmentContract, InventoryFulfillmentContract, InventoryStockContract
{
    public function __construct(
        private readonly InventoryLocationResolverContract $locations,
        private readonly InventoryPolicy $policy,
    ) {}

    public function itemForVariant(ProductVariant|string $variant, ?string $locationId = null): ?InventoryItem
    {
        $variantId = $variant instanceof ProductVariant ? $variant->id : $variant;
        $location = $this->locations->find($locationId);

        return InventoryItem::query()
            ->where('inventory_location_id', $location->id)
            ->where('product_variant_id', $variantId)
            ->first();
    }

    public function availableQuantity(ProductVariant|string $variant, ?string $locationId = null): ?string
    {
        if (! $this->policy->tracksInventory()) {
            return null;
        }

        $item = $this->itemForVariant($variant, $locationId);

        return $item?->availableQuantity();
    }

    public function availableQuantities(array $variantIds, ?string $locationId = null): array
    {
        if ($variantIds === [] || ! $this->policy->tracksInventory()) {
            return [];
        }

        $location = $this->locations->find($locationId);

        return InventoryItem::query()
            ->where('inventory_location_id', $location->id)
            ->whereIn('product_variant_id', array_values(array_unique($variantIds)))
            ->get()
            ->mapWithKeys(fn (InventoryItem $item) => [
                (string) $item->product_variant_id => $item->availableQuantity(),
            ])
            ->all();
    }

    public function ensureItem(ProductVariant $variant, ?string $locationId = null): InventoryItem
    {
        $location = $this->locations->find($locationId);

        $existing = InventoryItem::query()
            ->where('inventory_location_id', $location->id)
            ->where('product_variant_id', $variant->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        return InventoryItem::query()->create([
            'inventory_location_id' => $location->id,
            'product_variant_id' => $variant->id,
            'product_id' => $variant->product_id,
            'sku' => $variant->sku,
            'stock_reference' => $variant->stock_reference,
            'on_hand' => 0,
            'reserved' => 0,
        ]);
    }

    public function adjust(ProductVariant|string $variant, array $payload): InventoryItem
    {
        if (! array_key_exists('absolute', $payload) && ! array_key_exists('delta', $payload)) {
            throw new InventoryException('Provide absolute or delta for the stock adjustment.');
        }

        $reason = trim((string) ($payload['reason'] ?? ''));
        if ($reason === '') {
            throw new InventoryException('Adjustment reason is required.');
        }

        $variantModel = $variant instanceof ProductVariant
            ? $variant
            : ProductVariant::query()->with('product')->findOrFail($variant);

        return DB::transaction(function () use ($variantModel, $payload, $reason) {
            $item = $this->ensureItem($variantModel, $payload['location_id'] ?? null);
            $locked = InventoryItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();

            $beforeOnHand = Quantity::of($locked->on_hand);
            $beforeReserved = Quantity::of($locked->reserved);

            try {
                if (array_key_exists('absolute', $payload)) {
                    $afterOnHand = Quantity::max('0', $variantModel->normalizedQuantity($payload['absolute']));
                } else {
                    $delta = Quantity::of($payload['delta']);
                    if (! $variantModel->soldByWeight() && ! Quantity::isWhole($delta)) {
                        throw new InvalidArgumentException('Quantity must be a whole number for this product.');
                    }
                    $afterOnHand = Quantity::max('0', Quantity::add($beforeOnHand, $delta));
                }
            } catch (InvalidArgumentException $exception) {
                throw new InventoryException($exception->getMessage(), 0, $exception);
            }

            if (Quantity::isLessThan($afterOnHand, $beforeReserved) && ! $this->policy->allowsBackorders()) {
                throw new InventoryException('Cannot set on-hand below reserved quantity.');
            }

            $locked->forceFill(['on_hand' => $afterOnHand])->save();

            $deltaOnHand = Quantity::subtract($afterOnHand, $beforeOnHand);

            $this->recordMovement(
                item: $locked,
                type: InventoryMovementType::Adjustment,
                quantity: Quantity::of(ltrim($deltaOnHand, '-')),
                onHandDelta: $deltaOnHand,
                reservedDelta: Quantity::zero(),
                onHandBefore: $beforeOnHand,
                onHandAfter: $afterOnHand,
                reservedBefore: $beforeReserved,
                reservedAfter: $beforeReserved,
                reason: $reason,
                referenceType: 'adjustment',
                referenceId: null,
                idempotencyKey: null,
                actorType: $payload['actor_type'] ?? 'admin',
                actorId: $payload['actor_id'] ?? null,
            );

            return $locked->fresh() ?? $locked;
        });
    }

    public function reserveForOrder(string $orderId, array $lines, ?string $locationId = null): void
    {
        if (! $this->policy->tracksInventory()) {
            return;
        }

        DB::transaction(function () use ($orderId, $lines, $locationId) {
            foreach ($this->normalizedLines($lines) as $line) {
                $key = "order:{$orderId}:reserve:{$line['variant_id']}";
                if (InventoryReservation::query()->where('idempotency_key', $key)->exists()) {
                    continue;
                }

                $variant = ProductVariant::query()->findOrFail($line['variant_id']);
                $item = $this->itemForVariant($variant, $locationId);
                if (! $item) {
                    // No inventory row ⇒ variant is untracked (matches storefront availability).
                    continue;
                }

                $locked = InventoryItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();

                $available = $locked->availableQuantity();
                if (Quantity::isLessThan($available, $line['quantity']) && ! $this->policy->allowsBackorders()) {
                    throw new InventoryException(sprintf(
                        'Insufficient stock to reserve for "%s".',
                        $line['name'] ?? $variant->sku ?? $variant->id
                    ));
                }

                $beforeOnHand = Quantity::of($locked->on_hand);
                $beforeReserved = Quantity::of($locked->reserved);
                $afterReserved = Quantity::add($beforeReserved, $line['quantity']);

                $locked->forceFill(['reserved' => $afterReserved])->save();

                InventoryReservation::query()->create([
                    'inventory_item_id' => $locked->id,
                    'product_variant_id' => $variant->id,
                    'quantity' => $line['quantity'],
                    'status' => ReservationStatus::Active,
                    'reference_type' => 'order',
                    'reference_id' => $orderId,
                    'idempotency_key' => $key,
                ]);

                $this->recordMovement(
                    item: $locked,
                    type: InventoryMovementType::Reservation,
                    quantity: $line['quantity'],
                    onHandDelta: Quantity::zero(),
                    reservedDelta: $line['quantity'],
                    onHandBefore: $beforeOnHand,
                    onHandAfter: $beforeOnHand,
                    reservedBefore: $beforeReserved,
                    reservedAfter: $afterReserved,
                    reason: 'Reserved for order',
                    referenceType: 'order',
                    referenceId: $orderId,
                    idempotencyKey: $key.':movement',
                    actorType: 'system',
                    actorId: null,
                );
            }
        });
    }

    public function commitForOrder(string $orderId): void
    {
        if (! $this->policy->tracksInventory()) {
            return;
        }

        DB::transaction(function () use ($orderId) {
            $reservations = InventoryReservation::query()
                ->where('reference_type', 'order')
                ->where('reference_id', $orderId)
                ->where('status', ReservationStatus::Active)
                ->lockForUpdate()
                ->get();

            foreach ($reservations as $reservation) {
                $key = "order:{$orderId}:commit:{$reservation->product_variant_id}";
                if (InventoryMovement::query()->where('idempotency_key', $key)->exists()) {
                    $reservation->forceFill([
                        'status' => ReservationStatus::Committed,
                        'committed_at' => $reservation->committed_at ?? now(),
                    ])->save();

                    continue;
                }

                $locked = InventoryItem::query()->whereKey($reservation->inventory_item_id)->lockForUpdate()->firstOrFail();
                $beforeOnHand = Quantity::of($locked->on_hand);
                $beforeReserved = Quantity::of($locked->reserved);
                $qty = Quantity::of($reservation->quantity);

                $afterOnHand = Quantity::max('0', Quantity::subtract($beforeOnHand, $qty));
                $afterReserved = Quantity::max('0', Quantity::subtract($beforeReserved, $qty));

                $locked->forceFill([
                    'on_hand' => $afterOnHand,
                    'reserved' => $afterReserved,
                ])->save();

                $reservation->forceFill([
                    'status' => ReservationStatus::Committed,
                    'committed_at' => now(),
                ])->save();

                $this->recordMovement(
                    item: $locked,
                    type: InventoryMovementType::Commit,
                    quantity: $qty,
                    onHandDelta: Quantity::subtract('0', $qty),
                    reservedDelta: Quantity::subtract('0', $qty),
                    onHandBefore: $beforeOnHand,
                    onHandAfter: $afterOnHand,
                    reservedBefore: $beforeReserved,
                    reservedAfter: $afterReserved,
                    reason: 'Committed reservation for order',
                    referenceType: 'order',
                    referenceId: $orderId,
                    idempotencyKey: $key,
                    actorType: 'system',
                    actorId: null,
                );
            }
        });
    }

    public function reduceForOrder(string $orderId, array $lines, ?string $locationId = null): void
    {
        if (! $this->policy->tracksInventory()) {
            return;
        }

        DB::transaction(function () use ($orderId, $lines, $locationId) {
            foreach ($this->normalizedLines($lines) as $line) {
                $key = "order:{$orderId}:sale:{$line['variant_id']}";
                if (InventoryMovement::query()->where('idempotency_key', $key)->exists()) {
                    continue;
                }

                $variant = ProductVariant::query()->findOrFail($line['variant_id']);
                $item = $this->itemForVariant($variant, $locationId);
                if (! $item) {
                    // No inventory row ⇒ variant is untracked (matches storefront availability).
                    continue;
                }

                $locked = InventoryItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();

                $available = $locked->availableQuantity();
                if (Quantity::isLessThan($available, $line['quantity']) && ! $this->policy->allowsBackorders()) {
                    throw new InventoryException(sprintf(
                        'Insufficient stock for "%s".',
                        $line['name'] ?? $variant->sku ?? $variant->id
                    ));
                }

                $beforeOnHand = Quantity::of($locked->on_hand);
                $beforeReserved = Quantity::of($locked->reserved);
                $afterOnHand = Quantity::max('0', Quantity::subtract($beforeOnHand, $line['quantity']));

                $locked->forceFill(['on_hand' => $afterOnHand])->save();

                $this->recordMovement(
                    item: $locked,
                    type: InventoryMovementType::Sale,
                    quantity: $line['quantity'],
                    onHandDelta: Quantity::subtract('0', $line['quantity']),
                    reservedDelta: Quantity::zero(),
                    onHandBefore: $beforeOnHand,
                    onHandAfter: $afterOnHand,
                    reservedBefore: $beforeReserved,
                    reservedAfter: $beforeReserved,
                    reason: 'Sold with order',
                    referenceType: 'order',
                    referenceId: $orderId,
                    idempotencyKey: $key,
                    actorType: 'system',
                    actorId: null,
                    meta: ['policy' => 'on_place'],
                );
            }
        });
    }

    public function restoreForOrder(string $orderId, string $event, ?string $actorId = null): void
    {
        if (! $this->policy->tracksInventory()) {
            return;
        }

        $restoreKey = "order:{$orderId}:restore";
        if (InventoryMovement::query()->where('idempotency_key', $restoreKey)->exists()) {
            return;
        }

        // Also treat per-line restore keys as already restored.
        if (InventoryMovement::query()
            ->where('reference_type', 'order')
            ->where('reference_id', $orderId)
            ->where('type', InventoryMovementType::Restoration)
            ->exists()) {
            return;
        }

        DB::transaction(function () use ($orderId, $event, $actorId, $restoreKey) {
            if (InventoryMovement::query()->where('idempotency_key', $restoreKey)->lockForUpdate()->exists()) {
                return;
            }

            $activeReservations = InventoryReservation::query()
                ->where('reference_type', 'order')
                ->where('reference_id', $orderId)
                ->where('status', ReservationStatus::Active)
                ->lockForUpdate()
                ->get();

            if ($activeReservations->isNotEmpty()) {
                foreach ($activeReservations as $reservation) {
                    $locked = InventoryItem::query()->whereKey($reservation->inventory_item_id)->lockForUpdate()->firstOrFail();
                    $beforeOnHand = Quantity::of($locked->on_hand);
                    $beforeReserved = Quantity::of($locked->reserved);
                    $qty = Quantity::of($reservation->quantity);
                    $afterReserved = Quantity::max('0', Quantity::subtract($beforeReserved, $qty));

                    $locked->forceFill(['reserved' => $afterReserved])->save();
                    $reservation->forceFill([
                        'status' => ReservationStatus::Released,
                        'released_at' => now(),
                    ])->save();

                    $this->recordMovement(
                        item: $locked,
                        type: InventoryMovementType::ReservationRelease,
                        quantity: $qty,
                        onHandDelta: Quantity::zero(),
                        reservedDelta: Quantity::subtract('0', $qty),
                        onHandBefore: $beforeOnHand,
                        onHandAfter: $beforeOnHand,
                        reservedBefore: $beforeReserved,
                        reservedAfter: $afterReserved,
                        reason: 'Released reservation on '.$event,
                        referenceType: 'order',
                        referenceId: $orderId,
                        idempotencyKey: "order:{$orderId}:release:{$reservation->product_variant_id}",
                        actorType: $actorId ? 'admin' : 'system',
                        actorId: $actorId,
                    );
                }

                // Marker so duplicate cancel/refund does nothing.
                $this->recordMovement(
                    item: InventoryItem::query()->whereKey($activeReservations->first()->inventory_item_id)->firstOrFail(),
                    type: InventoryMovementType::Restoration,
                    quantity: Quantity::zero(),
                    onHandDelta: Quantity::zero(),
                    reservedDelta: Quantity::zero(),
                    onHandBefore: Quantity::zero(),
                    onHandAfter: Quantity::zero(),
                    reservedBefore: Quantity::zero(),
                    reservedAfter: Quantity::zero(),
                    reason: 'Order inventory restored via reservation release',
                    referenceType: 'order',
                    referenceId: $orderId,
                    idempotencyKey: $restoreKey,
                    actorType: $actorId ? 'admin' : 'system',
                    actorId: $actorId,
                    meta: ['event' => $event, 'mode' => 'release'],
                );

                return;
            }

            $sales = InventoryMovement::query()
                ->where('reference_type', 'order')
                ->where('reference_id', $orderId)
                ->whereIn('type', [InventoryMovementType::Sale, InventoryMovementType::Commit])
                ->lockForUpdate()
                ->get();

            if ($sales->isEmpty()) {
                return;
            }

            foreach ($sales as $sale) {
                $locked = InventoryItem::query()->whereKey($sale->inventory_item_id)->lockForUpdate()->firstOrFail();
                $beforeOnHand = Quantity::of($locked->on_hand);
                $beforeReserved = Quantity::of($locked->reserved);
                $qty = Quantity::of($sale->quantity);
                $afterOnHand = Quantity::add($beforeOnHand, $qty);

                $locked->forceFill(['on_hand' => $afterOnHand])->save();

                $this->recordMovement(
                    item: $locked,
                    type: InventoryMovementType::Restoration,
                    quantity: $qty,
                    onHandDelta: $qty,
                    reservedDelta: Quantity::zero(),
                    onHandBefore: $beforeOnHand,
                    onHandAfter: $afterOnHand,
                    reservedBefore: $beforeReserved,
                    reservedAfter: $beforeReserved,
                    reason: 'Restored stock on '.$event,
                    referenceType: 'order',
                    referenceId: $orderId,
                    idempotencyKey: "order:{$orderId}:restore:{$sale->product_variant_id}",
                    actorType: $actorId ? 'admin' : 'system',
                    actorId: $actorId,
                    meta: ['event' => $event, 'source_movement' => $sale->id],
                );
            }

            // Overall idempotency marker.
            $first = $sales->first();
            $this->recordMovement(
                item: InventoryItem::query()->whereKey($first->inventory_item_id)->firstOrFail(),
                type: InventoryMovementType::Restoration,
                quantity: Quantity::zero(),
                onHandDelta: Quantity::zero(),
                reservedDelta: Quantity::zero(),
                onHandBefore: Quantity::zero(),
                onHandAfter: Quantity::zero(),
                reservedBefore: Quantity::zero(),
                reservedAfter: Quantity::zero(),
                reason: 'Order inventory restore completed',
                referenceType: 'order',
                referenceId: $orderId,
                idempotencyKey: $restoreKey,
                actorType: $actorId ? 'admin' : 'system',
                actorId: $actorId,
                meta: ['event' => $event, 'mode' => 'sale_restore'],
            );
        });
    }

    public function handleOrderPlaced(string $orderId, array $lines, ?string $locationId = null): void
    {
        if (! $this->policy->tracksInventory()) {
            return;
        }

        if ($this->policy->reductionPolicy() === StockReductionPolicy::OnPayment) {
            $this->reserveForOrder($orderId, $lines, $locationId);

            return;
        }

        $this->reduceForOrder($orderId, $lines, $locationId);
    }

    public function handlePaymentCaptured(string $orderId): void
    {
        if (! $this->policy->tracksInventory()) {
            return;
        }

        if ($this->policy->reductionPolicy() !== StockReductionPolicy::OnPayment) {
            return;
        }

        $this->commitForOrder($orderId);
    }

    public function handleOrderCancelled(string $orderId, ?string $actorId = null): void
    {
        if (! $this->policy->restorationPolicy()->restoresOnCancel()) {
            // Still release uncommitted reservations so stock is not stuck reserved.
            $this->releaseActiveReservations($orderId, $actorId);

            return;
        }

        $this->restoreForOrder($orderId, 'cancel', $actorId);
    }

    public function handleOrderRefunded(string $orderId, ?string $actorId = null): void
    {
        if (! $this->policy->restorationPolicy()->restoresOnRefund()) {
            return;
        }

        $this->restoreForOrder($orderId, 'refund', $actorId);
    }

    private function releaseActiveReservations(string $orderId, ?string $actorId = null): void
    {
        DB::transaction(function () use ($orderId) {
            $reservations = InventoryReservation::query()
                ->where('reference_type', 'order')
                ->where('reference_id', $orderId)
                ->where('status', ReservationStatus::Active)
                ->lockForUpdate()
                ->get();

            foreach ($reservations as $reservation) {
                $locked = InventoryItem::query()->whereKey($reservation->inventory_item_id)->lockForUpdate()->firstOrFail();
                $beforeReserved = Quantity::of($locked->reserved);
                $qty = Quantity::of($reservation->quantity);
                $afterReserved = Quantity::max('0', Quantity::subtract($beforeReserved, $qty));
                $locked->forceFill(['reserved' => $afterReserved])->save();
                $reservation->forceFill([
                    'status' => ReservationStatus::Released,
                    'released_at' => now(),
                ])->save();
            }
        });
    }

    /**
     * @param  list<array{variant_id: string, quantity: string|int, name?: string}>  $lines
     * @return list<array{variant_id: string, quantity: string, name?: string}>
     */
    private function normalizedLines(array $lines): array
    {
        $normalized = [];

        foreach ($lines as $line) {
            $variantId = (string) ($line['variant_id'] ?? '');
            $qty = Quantity::of($line['quantity'] ?? 0);
            if ($variantId === '' || ! Quantity::isPositive($qty)) {
                continue;
            }

            if (! isset($normalized[$variantId])) {
                $normalized[$variantId] = [
                    'variant_id' => $variantId,
                    'quantity' => Quantity::zero(),
                    'name' => $line['name'] ?? null,
                ];
            }

            $normalized[$variantId]['quantity'] = Quantity::add($normalized[$variantId]['quantity'], $qty);
        }

        return array_values($normalized);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function recordMovement(
        InventoryItem $item,
        InventoryMovementType $type,
        string $quantity,
        string $onHandDelta,
        string $reservedDelta,
        string $onHandBefore,
        string $onHandAfter,
        string $reservedBefore,
        string $reservedAfter,
        ?string $reason,
        ?string $referenceType,
        ?string $referenceId,
        ?string $idempotencyKey,
        ?string $actorType,
        ?string $actorId,
        array $meta = [],
    ): void {
        if ($idempotencyKey && InventoryMovement::query()->where('idempotency_key', $idempotencyKey)->exists()) {
            return;
        }

        InventoryMovement::query()->create([
            'inventory_item_id' => $item->id,
            'inventory_location_id' => $item->inventory_location_id,
            'product_variant_id' => $item->product_variant_id,
            'type' => $type,
            'quantity' => $quantity,
            'on_hand_delta' => $onHandDelta,
            'reserved_delta' => $reservedDelta,
            'on_hand_before' => $onHandBefore,
            'on_hand_after' => $onHandAfter,
            'reserved_before' => $reservedBefore,
            'reserved_after' => $reservedAfter,
            'reason' => $reason,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'idempotency_key' => $idempotencyKey,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'meta' => $meta,
        ]);
    }
}
