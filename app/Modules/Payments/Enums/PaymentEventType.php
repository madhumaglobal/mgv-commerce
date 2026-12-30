<?php

namespace App\Modules\Payments\Enums;

enum PaymentEventType: string
{
    case Initiated = 'initiated';
    case Verified = 'verified';
    case Paid = 'paid';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case Collected = 'collected';
    case Settled = 'settled';
    case WebhookReceived = 'webhook_received';
    case WebhookDuplicate = 'webhook_duplicate';
    case Error = 'error';
}
