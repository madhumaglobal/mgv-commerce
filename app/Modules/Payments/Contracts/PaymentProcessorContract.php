<?php

namespace App\Modules\Payments\Contracts;

use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Data\PaymentVerificationResult;
use App\Modules\Payments\Data\RefundResult;
use App\Modules\Payments\Data\WebhookResult;
use App\Modules\Payments\Models\Payment;
use Illuminate\Http\Request;

/**
 * Application service for payment lifecycle. Checkout and admin controllers
 * depend on this contract — never on concrete gateways.
 */
interface PaymentProcessorContract
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function initiate(
        Order $order,
        string $gateway,
        ?string $idempotencyKey = null,
        ?string $returnUrl = null,
        ?string $cancelUrl = null,
        array $metadata = [],
    ): Payment;

    public function verify(Payment|string $payment, array $payload = []): PaymentVerificationResult;

    public function refund(Payment|string $payment, string $amount, ?string $reason = null): RefundResult;

    public function handleWebhook(string $gateway, Request $request): WebhookResult;

    public function markFailed(Payment|string $payment, ?string $reason = null): Payment;

    public function markCancelled(Payment|string $payment, ?string $reason = null): Payment;

    public function findByIntentId(string $intentId): ?Payment;

    public function findByTransactionReference(string $reference): ?Payment;

    /**
     * @return list<PaymentGatewayInterface>
     */
    public function availableGateways(): array;
}
