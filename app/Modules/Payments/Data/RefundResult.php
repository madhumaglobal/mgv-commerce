<?php

namespace App\Modules\Payments\Data;

use App\Modules\Payments\Enums\PaymentStatus;

final class RefundResult
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly bool $successful,
        public readonly PaymentStatus $status,
        public readonly string $amount,
        public readonly ?string $refundReference = null,
        public readonly ?string $message = null,
        public readonly array $meta = [],
    ) {}
}
