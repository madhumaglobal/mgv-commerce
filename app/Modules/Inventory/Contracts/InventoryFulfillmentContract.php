<?php

namespace App\Modules\Inventory\Contracts;

/**
 * Order-facing stock reservation, reduction, and restoration.
 *
 * @phpstan-type StockLine array{variant_id: string, quantity: string|int, name?: string}
 */
interface InventoryFulfillmentContract
{
    /**
     * @param  list<StockLine>  $lines
     */
    public function reserveForOrder(string $orderId, array $lines, ?string $locationId = null): void;

    /**
     * Commit active reservations into a sale (on_hand and reserved decrease).
     */
    public function commitForOrder(string $orderId): void;

    /**
     * Immediately reduce stock for an order (on_place policy). Idempotent per order.
     *
     * @param  list<StockLine>  $lines
     */
    public function reduceForOrder(string $orderId, array $lines, ?string $locationId = null): void;

    /**
     * Restore stock for a cancelled/refunded order. Idempotent — never restores twice.
     */
    public function restoreForOrder(string $orderId, string $event, ?string $actorId = null): void;

    /**
     * Apply the configured reduction policy after an order is placed.
     *
     * @param  list<StockLine>  $lines
     */
    public function handleOrderPlaced(string $orderId, array $lines, ?string $locationId = null): void;

    /**
     * Apply the configured reduction policy when payment is captured.
     */
    public function handlePaymentCaptured(string $orderId): void;

    public function handleOrderCancelled(string $orderId, ?string $actorId = null): void;

    public function handleOrderRefunded(string $orderId, ?string $actorId = null): void;
}
