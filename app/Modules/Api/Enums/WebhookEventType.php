<?php

namespace App\Modules\Api\Enums;

enum WebhookEventType: string
{
    case ProductCreated = 'product.created';
    case ProductUpdated = 'product.updated';
    case OrderCreated = 'order.created';
    case OrderUpdated = 'order.updated';
    case OrderCancelled = 'order.cancelled';
    case PaymentSuccess = 'payment.success';
    case PaymentFailed = 'payment.failed';
    case RefundCreated = 'refund.created';
    case InventoryUpdated = 'inventory.updated';
    case ShipmentUpdated = 'shipment.updated';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
