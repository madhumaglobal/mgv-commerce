<?php

namespace App\Modules\Api\Observers;

use App\Core\Support\Quantity;
use App\Modules\Api\Contracts\WebhookDispatcherContract;
use App\Modules\Api\Enums\WebhookEventType;
use App\Modules\Inventory\Models\InventoryItem;

class InventoryWebhookObserver
{
    public function __construct(private readonly WebhookDispatcherContract $webhooks) {}

    public function updated(InventoryItem $item): void
    {
        if (! $item->wasChanged(['on_hand', 'reserved'])) {
            return;
        }

        $this->webhooks->dispatch(
            WebhookEventType::InventoryUpdated,
            [
                'id' => $item->id,
                'sku' => $item->sku,
                'product_variant_id' => $item->product_variant_id,
                'on_hand' => Quantity::of($item->on_hand),
                'reserved' => Quantity::of($item->reserved),
                'available' => $item->availableQuantity(),
            ],
            'inventory.updated.'.$item->id.'.'.$item->updated_at?->timestamp,
        );
    }
}
