<?php

namespace App\Modules\Payments\Data;

use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;

final class PaymentIntent
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly Payment $payment,
        public readonly PaymentMethod $method,
        public readonly PaymentStatus $status,
        public readonly string $amount,
        public readonly ?string $redirectUrl = null,
        public readonly array $meta = [],
    ) {}
}
