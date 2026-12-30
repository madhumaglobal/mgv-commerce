<?php

namespace App\Modules\Payments\Data;

use App\Modules\Payments\Enums\PaymentStatus;

final class WebhookResult
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly bool $handled,
        public readonly bool $duplicate = false,
        public readonly ?string $deliveryId = null,
        public readonly ?string $eventType = null,
        public readonly ?string $transactionReference = null,
        public readonly ?PaymentStatus $paymentStatus = null,
        public readonly ?string $message = null,
        public readonly int $httpStatus = 200,
        public readonly array $meta = [],
    ) {}
}
