<?php

namespace App\Modules\Payments\Services;

use App\Modules\Payments\Enums\PaymentEventType;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\PaymentEvent;
use App\Modules\Payments\Support\SecretRedactor;
use Illuminate\Support\Facades\Log;

class PaymentHistoryRecorder
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $extraSecretKeys
     */
    public function record(
        Payment $payment,
        PaymentEventType $type,
        ?string $message = null,
        array $payload = [],
        array $extraSecretKeys = [],
    ): PaymentEvent {
        $safe = SecretRedactor::redact($payload, $extraSecretKeys);

        $event = PaymentEvent::query()->create([
            'payment_id' => $payment->id,
            'type' => $type,
            'message' => $message,
            'payload' => $safe,
        ]);

        Log::info('payment.'.$type->value, [
            'payment_id' => $payment->id,
            'gateway' => $payment->gatewayIdentifier(),
            'message' => $message,
            'payload' => $safe,
        ]);

        return $event;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function logGatewayError(string $gateway, string $message, array $context = []): void
    {
        Log::error('payment.gateway_error', [
            'gateway' => $gateway,
            'message' => $message,
            'context' => SecretRedactor::redact($context),
        ]);
    }
}
