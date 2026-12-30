<?php

namespace App\Modules\Payments\Services;

use App\Core\Support\Money;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Contracts\PaymentGatewayInterface;
use App\Modules\Payments\Contracts\PaymentGatewayRegistryContract;
use App\Modules\Payments\Contracts\PaymentProcessorContract;
use App\Modules\Payments\Data\PaymentInitiationRequest;
use App\Modules\Payments\Data\PaymentVerificationResult;
use App\Modules\Payments\Data\RefundResult;
use App\Modules\Payments\Data\WebhookResult;
use App\Modules\Payments\Enums\GatewayStatus;
use App\Modules\Payments\Enums\PaymentEventType;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Exceptions\PaymentProcessingException;
use App\Modules\Payments\Gateways\CounterPaymentGateway;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\PaymentWebhookDelivery;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentProcessor implements PaymentProcessorContract
{
    public function __construct(
        private readonly PaymentGatewayRegistryContract $registry,
        private readonly PaymentGatewaySettingsService $settings,
        private readonly PaymentHistoryRecorder $history,
    ) {}

    public function initiate(
        Order $order,
        string $gateway,
        ?string $idempotencyKey = null,
        ?string $returnUrl = null,
        ?string $cancelUrl = null,
        array $metadata = [],
    ): Payment {
        $gatewayInstance = $this->requireUsableGateway($gateway);
        $idempotencyKey = $idempotencyKey ?: (string) Str::ulid();
        $lock = Cache::lock('payment:initiate:'.$idempotencyKey, 15);

        if (! $lock->get()) {
            throw new PaymentProcessingException('Another payment initiation is already in progress.');
        }

        try {
            $existing = Payment::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing->load('events');
            }

            return DB::transaction(function () use (
                $order,
                $gateway,
                $gatewayInstance,
                $idempotencyKey,
                $returnUrl,
                $cancelUrl,
                $metadata,
            ) {
                $mode = $this->settings->mode($gateway);
                $credentials = $this->settings->credentials($gateway);

                $result = $gatewayInstance->initiate(new PaymentInitiationRequest(
                    order: $order,
                    amount: (string) $order->grand_total,
                    currency: (string) $order->currency,
                    mode: $mode,
                    idempotencyKey: $idempotencyKey,
                    returnUrl: $returnUrl,
                    cancelUrl: $cancelUrl,
                    metadata: $metadata,
                    credentials: $credentials,
                ));

                if (! $result->successful && $result->status === PaymentStatus::Failed) {
                    $this->history->logGatewayError($gateway, $result->message ?? 'Initiation failed.', [
                        'order_id' => $order->id,
                        'credentials_present' => array_keys($credentials),
                    ]);
                }

                $payment = Payment::query()->create([
                    'order_id' => $order->id,
                    'method' => $gateway === CounterPaymentGateway::IDENTIFIER
                        ? ($order->payment_method ?? PaymentMethod::Cash)
                        : $this->methodForGateway($gateway),
                    'status' => $result->status,
                    'amount' => $order->grand_total,
                    'refunded_amount' => Money::zero(),
                    'currency' => $order->currency,
                    'intent_id' => $result->transactionReference ?? ('intent_'.Str::lower(Str::random(20))),
                    'transaction_reference' => $result->transactionReference,
                    'idempotency_key' => $idempotencyKey,
                    'mode' => $mode,
                    'provider' => $gateway,
                    'gateway' => $gateway,
                    'failure_reason' => $result->successful ? null : $result->message,
                    'meta' => array_merge($result->meta, [
                        'redirect_url' => $result->redirectUrl,
                        'return_url' => $returnUrl,
                        'cancel_url' => $cancelUrl,
                    ]),
                    'failed_at' => $result->status === PaymentStatus::Failed ? now() : null,
                ]);

                $this->history->record(
                    $payment,
                    PaymentEventType::Initiated,
                    $result->message ?? 'Payment initiated.',
                    [
                        'status' => $result->status->value,
                        'transaction_reference' => $result->transactionReference,
                        'redirect_url' => $result->redirectUrl,
                        'meta' => $result->meta,
                    ],
                    $gatewayInstance->configurationSchema()->secretKeys(),
                );

                if ($result->status === PaymentStatus::Failed) {
                    $this->history->record($payment, PaymentEventType::Failed, $result->message, $result->meta);
                }

                return $payment->load('events');
            });
        } finally {
            $lock->release();
        }
    }

    public function verify(Payment|string $payment, array $payload = []): PaymentVerificationResult
    {
        $record = $this->resolve($payment);
        $gateway = $this->requireRegisteredGateway($record->gatewayIdentifier());

        try {
            $result = $gateway->verify($record, $payload);
        } catch (\Throwable $exception) {
            $this->history->logGatewayError($record->gatewayIdentifier(), $exception->getMessage(), [
                'payment_id' => $record->id,
            ]);
            $this->history->record($record, PaymentEventType::Error, $exception->getMessage());

            throw new PaymentProcessingException('Payment verification failed.', 0, $exception);
        }

        $this->applyVerification($record, $result);

        return $result;
    }

    public function refund(Payment|string $payment, string $amount, ?string $reason = null): RefundResult
    {
        $record = $this->resolve($payment);
        $gateway = $this->requireRegisteredGateway($record->gatewayIdentifier());

        $result = $gateway->refund($record, Money::of($amount), $reason);

        if ($result->successful) {
            $refundedTotal = Money::add((string) $record->refunded_amount, $result->amount);
            $status = Money::compare($refundedTotal, (string) $record->amount) >= 0
                ? PaymentStatus::Refunded
                : PaymentStatus::PartiallyRefunded;

            $record->forceFill([
                'refunded_amount' => $refundedTotal,
                'refund_reference' => $result->refundReference,
                'status' => $status,
                'meta' => array_merge($record->meta ?? [], ['last_refund' => $result->meta]),
            ])->save();

            $this->syncOrderPaymentStatus($record);

            $this->history->record($record, PaymentEventType::Refunded, $result->message, [
                'amount' => $result->amount,
                'refund_reference' => $result->refundReference,
                'status' => $status->value,
                'meta' => $result->meta,
            ]);
        } else {
            $this->history->record($record, PaymentEventType::Error, $result->message ?? 'Refund failed.', [
                'amount' => $result->amount,
            ]);
        }

        return $result;
    }

    public function handleWebhook(string $gateway, Request $request): WebhookResult
    {
        $gatewayInstance = $this->requireRegisteredGateway($gateway);

        try {
            $result = $gatewayInstance->handleWebhook($request);
        } catch (\Throwable $exception) {
            $this->history->logGatewayError($gateway, $exception->getMessage(), [
                'headers' => [
                    'signature_present' => $request->headers->has('X-Test-Signature')
                        || $request->headers->has('Stripe-Signature')
                        || $request->headers->has('X-Razorpay-Signature'),
                ],
            ]);

            return new WebhookResult(
                handled: false,
                message: 'Webhook processing error.',
                httpStatus: 500,
            );
        }

        if (! $result->handled) {
            return $result;
        }

        if ($result->deliveryId) {
            $existing = PaymentWebhookDelivery::query()
                ->where('gateway', $gateway)
                ->where('delivery_id', $result->deliveryId)
                ->first();

            if ($existing) {
                return $this->duplicateWebhookResult($result);
            }
        }

        try {
            return DB::transaction(function () use ($gateway, $result, $request) {
                $payment = $result->transactionReference
                    ? Payment::query()
                        ->where('transaction_reference', $result->transactionReference)
                        ->lockForUpdate()
                        ->first()
                    : null;

                if ($result->deliveryId) {
                    PaymentWebhookDelivery::query()->create([
                        'gateway' => $gateway,
                        'delivery_id' => $result->deliveryId,
                        'event_type' => $result->eventType,
                        'payload_hash' => hash('sha256', $request->getContent()),
                        'status' => 'processed',
                        'payment_id' => $payment?->id,
                        'meta' => $result->meta,
                        'processed_at' => now(),
                    ]);
                }

                if ($payment) {
                    $this->history->record($payment, PaymentEventType::WebhookReceived, $result->message, [
                        'delivery_id' => $result->deliveryId,
                        'event_type' => $result->eventType,
                        'status' => $result->paymentStatus?->value,
                    ]);

                    if (($result->meta['refund_amount_subunits'] ?? null) !== null) {
                        $this->syncRefundFromWebhook($payment, $result->meta);
                    }

                    if ($result->paymentStatus) {
                        $this->applyVerification($payment, new PaymentVerificationResult(
                            successful: $result->paymentStatus === PaymentStatus::Paid,
                            status: $result->paymentStatus,
                            // Keep the gateway order / initiation reference stable for lookups.
                            transactionReference: $payment->transaction_reference,
                            message: $result->message,
                            meta: $result->meta,
                        ));
                    }
                }

                return $result;
            });
        } catch (UniqueConstraintViolationException) {
            return $this->duplicateWebhookResult($result);
        }
    }

    private function duplicateWebhookResult(WebhookResult $result): WebhookResult
    {
        if ($result->transactionReference) {
            $payment = $this->findByTransactionReference($result->transactionReference);
            if ($payment) {
                $this->history->record(
                    $payment,
                    PaymentEventType::WebhookDuplicate,
                    'Duplicate webhook delivery ignored.',
                    ['delivery_id' => $result->deliveryId, 'event_type' => $result->eventType]
                );
            }
        }

        return new WebhookResult(
            handled: true,
            duplicate: true,
            deliveryId: $result->deliveryId,
            eventType: $result->eventType,
            transactionReference: $result->transactionReference,
            paymentStatus: $result->paymentStatus,
            message: 'Duplicate webhook ignored.',
            httpStatus: 200,
            meta: $result->meta,
        );
    }

    public function markFailed(Payment|string $payment, ?string $reason = null): Payment
    {
        $record = $this->resolve($payment);
        $record->forceFill([
            'status' => PaymentStatus::Failed,
            'failure_reason' => $reason ?? 'Payment failed',
            'failed_at' => now(),
        ])->save();

        $this->history->record($record, PaymentEventType::Failed, $reason);

        return $record->fresh(['events']) ?? $record;
    }

    public function markCancelled(Payment|string $payment, ?string $reason = null): Payment
    {
        $record = $this->resolve($payment);
        $record->forceFill([
            'status' => PaymentStatus::Cancelled,
            'failure_reason' => $reason ?? 'Payment cancelled',
            'cancelled_at' => now(),
        ])->save();

        $this->history->record($record, PaymentEventType::Cancelled, $reason);

        return $record->fresh(['events']) ?? $record;
    }

    public function findByIntentId(string $intentId): ?Payment
    {
        return Payment::query()->where('intent_id', $intentId)->first();
    }

    public function findByTransactionReference(string $reference): ?Payment
    {
        return Payment::query()->where('transaction_reference', $reference)->first();
    }

    public function availableGateways(): array
    {
        return $this->registry->enabled()->values()->all();
    }

    private function applyVerification(Payment $payment, PaymentVerificationResult $result): void
    {
        $apply = function () use ($payment, $result): void {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->first() ?? $payment;

            // Late failure/cancel after capture must not regress a captured payment.
            if ($locked->isCaptured() && ! $result->status->isSuccessfulCapture() && $result->status !== PaymentStatus::Authorized) {
                $this->history->record($locked, PaymentEventType::Verified, 'Ignored status regression; payment already captured.', [
                    'ignored_status' => $result->status->value,
                    'meta' => $result->meta,
                ]);

                return;
            }

            if ($locked->status === $result->status && $locked->isCaptured()) {
                $locked->forceFill([
                    'meta' => array_merge($locked->meta ?? [], $result->meta),
                ])->save();

                $this->history->record($locked, PaymentEventType::Verified, 'Payment already captured; metadata refreshed.', [
                    'meta' => $result->meta,
                ]);

                return;
            }

            $updates = [
                'status' => $result->status,
                'transaction_reference' => $locked->transaction_reference ?: $result->transactionReference,
                'meta' => array_merge($locked->meta ?? [], $result->meta),
            ];

            if ($result->status === PaymentStatus::Paid || $result->status === PaymentStatus::Authorized) {
                $updates['paid_at'] = $result->status === PaymentStatus::Paid
                    ? ($locked->paid_at ?? now())
                    : $locked->paid_at;
                $updates['failure_reason'] = null;
                $updates['failed_at'] = null;
                $updates['cancelled_at'] = null;
            } elseif ($result->status === PaymentStatus::Failed) {
                $updates['failed_at'] = now();
                $updates['failure_reason'] = $result->message;
            } elseif ($result->status === PaymentStatus::Cancelled) {
                $updates['cancelled_at'] = now();
                $updates['failure_reason'] = $result->message;
            }

            $locked->forceFill($updates)->save();
            $this->syncOrderPaymentStatus($locked);

            $eventType = match ($result->status) {
                PaymentStatus::Paid => PaymentEventType::Paid,
                PaymentStatus::Failed => PaymentEventType::Failed,
                PaymentStatus::Cancelled => PaymentEventType::Cancelled,
                default => PaymentEventType::Verified,
            };

            $this->history->record($locked, $eventType, $result->message, [
                'status' => $result->status->value,
                'meta' => $result->meta,
            ]);
        };

        if (DB::transactionLevel() > 0) {
            $apply();
            $payment->refresh();

            return;
        }

        DB::transaction($apply);
        $payment->refresh();
    }

    private function syncOrderPaymentStatus(Payment $payment): void
    {
        if (! $payment->order_id) {
            return;
        }

        Order::query()->whereKey($payment->order_id)->update([
            'payment_status' => $payment->status->value,
        ]);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function syncRefundFromWebhook(Payment $payment, array $meta): void
    {
        $subunits = $meta['refund_amount_subunits'] ?? null;
        if (! is_numeric($subunits)) {
            return;
        }

        $refundId = (string) ($meta['razorpay_refund_id'] ?? $meta['stripe_refund_id'] ?? '');
        $seen = (array) ($payment->meta['synced_refund_ids'] ?? []);
        if ($refundId !== '' && in_array($refundId, $seen, true)) {
            return;
        }

        $amount = Money::of(
            (string) BigDecimal::of((string) $subunits)
                ->dividedBy(100, Money::SCALE, RoundingMode::HalfUp)
        );

        if ($refundId !== '') {
            $seen[] = $refundId;
        }

        $refundedTotal = Money::add((string) $payment->refunded_amount, $amount);
        $status = Money::compare($refundedTotal, (string) $payment->amount) >= 0
            ? PaymentStatus::Refunded
            : PaymentStatus::PartiallyRefunded;

        $payment->forceFill([
            'refunded_amount' => $refundedTotal,
            'refund_reference' => $refundId !== '' ? $refundId : $payment->refund_reference,
            'status' => $status,
            'meta' => array_merge($payment->meta ?? [], [
                'last_refund' => $meta,
                'razorpay_refund_status' => $meta['razorpay_refund_status'] ?? null,
                'stripe_refund_status' => $meta['stripe_refund_status'] ?? null,
                'synced_refund_ids' => $seen,
            ]),
        ])->save();

        $this->syncOrderPaymentStatus($payment);

        $this->history->record($payment, PaymentEventType::Refunded, 'Refund status synchronized from webhook.', [
            'amount' => $amount,
            'status' => $status->value,
            'meta' => $meta,
        ]);
    }

    private function requireUsableGateway(string $identifier): PaymentGatewayInterface
    {
        $gateway = $this->requireRegisteredGateway($identifier);

        if ($gateway->status() !== GatewayStatus::Available) {
            throw new PaymentProcessingException("Payment gateway [{$identifier}] is not available ({$gateway->status()->value}).");
        }

        $currency = strtoupper((string) (request()->input('currency') ?: ''));
        // Currency check happens against order in initiate — validated there via order currency.
        if ($currency !== '' && ! in_array($currency, $gateway->supportedCurrencies(), true)) {
            throw new PaymentProcessingException("Currency [{$currency}] is not supported by [{$identifier}].");
        }

        return $gateway;
    }

    private function requireRegisteredGateway(string $identifier): PaymentGatewayInterface
    {
        if ($identifier === '' || ! $this->registry->has($identifier)) {
            throw new PaymentProcessingException('Payment gateway is not registered.');
        }

        return $this->registry->get($identifier);
    }

    private function resolve(Payment|string $payment): Payment
    {
        if ($payment instanceof Payment) {
            return $payment->fresh(['events']) ?? $payment;
        }

        $record = Payment::query()->whereKey($payment)->first()
            ?? $this->findByIntentId($payment)
            ?? $this->findByTransactionReference($payment);

        if (! $record) {
            throw new PaymentProcessingException('Payment was not found.');
        }

        return $record;
    }

    private function methodForGateway(string $gateway): PaymentMethod
    {
        return match ($gateway) {
            'cod' => PaymentMethod::Cod,
            'razorpay' => PaymentMethod::Razorpay,
            'stripe' => PaymentMethod::Stripe,
            'test', 'simulated', 'manual' => PaymentMethod::Card,
            default => PaymentMethod::Card,
        };
    }
}
