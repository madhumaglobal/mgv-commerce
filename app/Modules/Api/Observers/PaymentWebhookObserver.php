<?php

namespace App\Modules\Api\Observers;

use App\Core\Support\Money;
use App\Modules\Api\Contracts\WebhookDispatcherContract;
use App\Modules\Api\Enums\WebhookEventType;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;

class PaymentWebhookObserver
{
    public function __construct(private readonly WebhookDispatcherContract $webhooks) {}

    public function updated(Payment $payment): void
    {
        if ($payment->wasChanged('status')) {
            if ($payment->status === PaymentStatus::Paid) {
                $this->webhooks->dispatch(
                    WebhookEventType::PaymentSuccess,
                    $this->payload($payment),
                    'payment.success.'.$payment->id,
                );
            }

            if ($payment->status === PaymentStatus::Failed) {
                $this->webhooks->dispatch(
                    WebhookEventType::PaymentFailed,
                    $this->payload($payment),
                    'payment.failed.'.$payment->id,
                );
            }
        }

        if ($payment->wasChanged('refunded_amount')) {
            $previous = (string) ($payment->getOriginal('refunded_amount') ?? '0');
            $current = (string) $payment->refunded_amount;

            if (Money::compare($current, $previous) === 1) {
                $this->webhooks->dispatch(
                    WebhookEventType::RefundCreated,
                    $this->payload($payment) + [
                        'refunded_amount' => $current,
                        'previous_refunded_amount' => Money::of($previous),
                    ],
                    'refund.created.'.$payment->id.'.'.$current,
                );
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Payment $payment): array
    {
        return [
            'id' => $payment->id,
            'order_id' => $payment->order_id,
            'method' => $payment->method?->value,
            'status' => $payment->status?->value,
            'amount' => (string) $payment->amount,
            'currency' => $payment->currency,
        ];
    }
}
