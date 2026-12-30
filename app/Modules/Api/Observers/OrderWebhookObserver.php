<?php

namespace App\Modules\Api\Observers;

use App\Core\Support\Money;
use App\Modules\Api\Contracts\WebhookDispatcherContract;
use App\Modules\Api\Enums\WebhookEventType;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;

class OrderWebhookObserver
{
    public function __construct(private readonly WebhookDispatcherContract $webhooks) {}

    public function created(Order $order): void
    {
        $this->webhooks->dispatch(WebhookEventType::OrderCreated, $this->payload($order), 'order.created.'.$order->id);
    }

    public function updated(Order $order): void
    {
        if ($order->wasChanged('status') && $order->status === OrderStatus::Cancelled) {
            $this->webhooks->dispatch(
                WebhookEventType::OrderCancelled,
                $this->payload($order),
                'order.cancelled.'.$order->id.'.'.$order->updated_at?->timestamp,
            );

            return;
        }

        $this->webhooks->dispatch(
            WebhookEventType::OrderUpdated,
            $this->payload($order),
            'order.updated.'.$order->id.'.'.$order->updated_at?->timestamp,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Order $order): array
    {
        return [
            'id' => $order->id,
            'number' => $order->number,
            'status' => $order->status?->value,
            'payment_status' => $order->payment_status?->value,
            'grand_total' => Money::format((string) $order->grand_total),
            'currency' => $order->currency,
            'customer_id' => $order->customer_id,
        ];
    }
}
