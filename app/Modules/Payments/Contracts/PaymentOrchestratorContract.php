<?php

namespace App\Modules\Payments\Contracts;

use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Data\PaymentIntent;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Models\Payment;

interface PaymentOrchestratorContract
{
    /**
     * @param  array{amount?: string, shipping_zone_id?: string|null}  $context
     * @return list<PaymentMethod>
     */
    public function availableMethods(array $context = []): array;

    public function createIntent(Order $order, PaymentMethod $method): PaymentIntent;

    public function confirm(Payment|string $payment): PaymentIntent;

    public function cancel(Payment|string $payment, ?string $reason = null): PaymentIntent;

    public function fail(Payment|string $payment, ?string $reason = null): PaymentIntent;

    public function findByIntentId(string $intentId): ?Payment;
}
