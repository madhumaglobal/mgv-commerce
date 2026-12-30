<?php

namespace App\Modules\Shipping\Contracts;

use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Models\Shipment;

interface ShipmentManagementContract
{
    /**
     * Create a shipment (full or partial) for an order without changing order status.
     *
     * @param  array<string, mixed>  $payload
     */
    public function createForOrder(Order $order, array $payload, ?string $adminId = null): Shipment;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Shipment $shipment, array $payload, ?string $adminId = null): Shipment;

    /**
     * Remaining shippable quantity per order item (excludes cancelled shipments).
     *
     * @return array<string, int> order_item_id => remaining qty
     */
    public function remainingQuantities(Order $order): array;

    /**
     * Backfill provider defaults + initial history for checkout/manual placeholder shipments.
     */
    public function ensureInitialShipmentDefaults(Shipment $shipment): void;
}
