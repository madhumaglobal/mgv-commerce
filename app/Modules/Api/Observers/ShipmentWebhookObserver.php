<?php

namespace App\Modules\Api\Observers;

use App\Modules\Api\Contracts\WebhookDispatcherContract;
use App\Modules\Api\Enums\WebhookEventType;
use App\Modules\Shipping\Models\Shipment;

class ShipmentWebhookObserver
{
    public function __construct(private readonly WebhookDispatcherContract $webhooks) {}

    public function updated(Shipment $shipment): void
    {
        $this->webhooks->dispatch(
            WebhookEventType::ShipmentUpdated,
            [
                'id' => $shipment->id,
                'order_id' => $shipment->order_id,
                'status' => $shipment->status?->value,
                'tracking_number' => $shipment->tracking_number,
                'provider_key' => $shipment->provider_key,
                'provider_name' => $shipment->provider_name,
            ],
            'shipment.updated.'.$shipment->id.'.'.$shipment->updated_at?->timestamp,
        );
    }
}
