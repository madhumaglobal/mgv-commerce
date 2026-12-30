<?php

namespace App\Modules\Payments\Data;

use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Enums\PaymentMode;

final class PaymentInitiationRequest
{
    /**
     * @param  array<string, mixed>  $metadata
     * @param  array<string, mixed>  $credentials
     */
    public function __construct(
        public readonly Order $order,
        public readonly string $amount,
        public readonly string $currency,
        public readonly PaymentMode $mode,
        public readonly ?string $idempotencyKey = null,
        public readonly ?string $returnUrl = null,
        public readonly ?string $cancelUrl = null,
        public readonly array $metadata = [],
        public readonly array $credentials = [],
    ) {}
}
