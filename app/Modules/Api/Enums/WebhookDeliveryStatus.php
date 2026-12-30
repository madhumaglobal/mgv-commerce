<?php

namespace App\Modules\Api\Enums;

enum WebhookDeliveryStatus: string
{
    case Pending = 'pending';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Discarded = 'discarded';
}
