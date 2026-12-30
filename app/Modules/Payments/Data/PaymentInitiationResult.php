<?php

namespace App\Modules\Payments\Data;

use App\Modules\Payments\Enums\PaymentStatus;

final class PaymentInitiationResult
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly bool $successful,
        public readonly PaymentStatus $status,
        public readonly ?string $transactionReference = null,
        public readonly ?string $redirectUrl = null,
        public readonly ?string $message = null,
        public readonly array $meta = [],
    ) {}
}
