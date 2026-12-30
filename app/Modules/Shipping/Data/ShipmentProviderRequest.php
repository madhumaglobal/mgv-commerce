<?php

namespace App\Modules\Shipping\Data;

use App\Modules\Orders\Models\Order;

final class ShipmentProviderRequest
{
    /**
     * @param  list<array{order_item_id: string, quantity: string|int, name?: string|null, sku?: string|null}>  $items
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly Order $order,
        public readonly array $items,
        public readonly ?string $shippingMethodId,
        public readonly ?string $methodName,
        public readonly ?string $trackingNumber,
        public readonly ?string $trackingUrl,
        public readonly ?string $notes,
        public readonly array $meta = [],
    ) {}
}
