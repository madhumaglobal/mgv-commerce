<?php

namespace App\Modules\Payments\Gateways;

use App\Core\Support\Money;
use App\Modules\Payments\Contracts\PaymentGatewayInterface;
use App\Modules\Payments\Contracts\ProvidesCheckoutMethod;
use App\Modules\Payments\Contracts\StripeClientContract;
use App\Modules\Payments\Data\GatewayConfigurationField;
use App\Modules\Payments\Data\GatewayConfigurationSchema;
use App\Modules\Payments\Data\PaymentInitiationRequest;
use App\Modules\Payments\Data\PaymentInitiationResult;
use App\Modules\Payments\Data\PaymentVerificationResult;
use App\Modules\Payments\Data\RefundResult;
use App\Modules\Payments\Data\WebhookResult;
use App\Modules\Payments\Enums\GatewayStatus;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Exceptions\PaymentProcessingException;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\PaymentGatewaySettingsService;
use App\Modules\Payments\Services\PaymentHistoryRecorder;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\Request;

/**
 * Official Stripe Payment Intent integration via PaymentGatewayInterface.
 *
 * Browser redirects never mark a payment paid — only PaymentIntent retrieve
 * and/or verified webhooks do.
 */
class StripePaymentGateway implements PaymentGatewayInterface, ProvidesCheckoutMethod
{
    public const IDENTIFIER = 'stripe';

    public function checkoutMethod(): PaymentMethod
    {
        return PaymentMethod::Stripe;
    }

    /**
     * @param  array{amount?: string, shipping_zone_id?: string|null}  $context
     */
    public function isAvailableFor(array $context = []): bool
    {
        return $this->status() === GatewayStatus::Available;
    }

    public function __construct(
        private readonly PaymentGatewaySettingsService $settings,
        private readonly PaymentHistoryRecorder $history,
    ) {}

    private function client(): StripeClientContract
    {
        return app(StripeClientContract::class);
    }

    public function identifier(): string
    {
        return self::IDENTIFIER;
    }

    public function name(): string
    {
        return 'Stripe';
    }

    public function configurationSchema(): GatewayConfigurationSchema
    {
        return new GatewayConfigurationSchema(
            fields: [
                new GatewayConfigurationField(
                    key: 'publishable_key',
                    label: 'Publishable key',
                    type: 'string',
                    secret: false,
                    required: true,
                    description: 'pk_test_… / pk_live_… — safe for Stripe.js in the browser.',
                ),
                new GatewayConfigurationField(
                    key: 'secret_key',
                    label: 'Secret key',
                    type: 'string',
                    secret: true,
                    required: true,
                    description: 'sk_test_… / sk_live_… — server only. Never sent to the browser.',
                ),
                new GatewayConfigurationField(
                    key: 'webhook_secret',
                    label: 'Webhook signing secret',
                    type: 'string',
                    secret: true,
                    required: true,
                    description: 'whsec_… from the Stripe webhook endpoint.',
                ),
            ],
            supportsTestMode: true,
            supportsLiveMode: true,
            supportsWebhooks: true,
            supportsRefunds: true,
        );
    }

    public function initiate(PaymentInitiationRequest $request): PaymentInitiationResult
    {
        if ($this->status() !== GatewayStatus::Available) {
            return new PaymentInitiationResult(
                successful: false,
                status: PaymentStatus::Failed,
                message: 'Stripe is not available.',
            );
        }

        $currency = strtolower($request->currency);
        if (! in_array(strtoupper($request->currency), $this->supportedCurrencies(), true)) {
            return new PaymentInitiationResult(
                successful: false,
                status: PaymentStatus::Failed,
                message: "Currency [{$request->currency}] is not supported by Stripe in this integration.",
            );
        }

        try {
            $this->client()->configure($request->credentials);
            $amountSubunits = $this->toSubunits($request->amount);

            $payload = [
                'amount' => $amountSubunits,
                'currency' => $currency,
                'automatic_payment_methods' => ['enabled' => true],
                'metadata' => [
                    'mgv_order_id' => (string) $request->order->id,
                    'mgv_order_number' => (string) $request->order->number,
                    'idempotency_key' => (string) $request->idempotencyKey,
                ],
                'description' => 'Order '.$request->order->number,
            ];
            if (filled($request->order->email)) {
                $payload['receipt_email'] = (string) $request->order->email;
            }

            $intent = $this->client()->createPaymentIntent($payload);
        } catch (\Throwable $exception) {
            $this->history->logGatewayError(self::IDENTIFIER, $exception->getMessage(), [
                'order_id' => $request->order->id,
                'phase' => 'create_payment_intent',
            ]);

            return new PaymentInitiationResult(
                successful: false,
                status: PaymentStatus::Failed,
                message: 'Unable to create Stripe PaymentIntent.',
            );
        }

        $intentId = (string) ($intent['id'] ?? '');
        $clientSecret = (string) ($intent['client_secret'] ?? '');
        if ($intentId === '' || $clientSecret === '') {
            return new PaymentInitiationResult(
                successful: false,
                status: PaymentStatus::Failed,
                message: 'Stripe did not return a PaymentIntent id/client_secret.',
            );
        }

        $publishableKey = (string) ($request->credentials['publishable_key'] ?? '');

        return new PaymentInitiationResult(
            successful: true,
            status: PaymentStatus::Pending,
            transactionReference: $intentId,
            redirectUrl: route('storefront.checkout.payment.stripe', $intentId),
            message: 'Stripe PaymentIntent created.',
            meta: [
                'stripe_payment_intent_id' => $intentId,
                'stripe_client_secret' => $clientSecret,
                'stripe_intent_status' => $intent['status'] ?? 'requires_payment_method',
                'amount_subunits' => $amountSubunits,
                'currency' => strtoupper($request->currency),
                'publishable_key' => $publishableKey,
                'mode' => $request->mode->value,
            ],
        );
    }

    public function verify(Payment $payment, array $payload = []): PaymentVerificationResult
    {
        if ($payment->isPaid()) {
            return new PaymentVerificationResult(
                successful: true,
                status: PaymentStatus::Paid,
                transactionReference: $payment->transaction_reference,
                message: 'Payment already captured.',
                meta: ['idempotent' => true],
            );
        }

        $intentId = (string) ($payload['payment_intent_id']
            ?? $payload['stripe_payment_intent_id']
            ?? $payment->transaction_reference
            ?? '');

        if ($intentId === '') {
            return new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Pending,
                transactionReference: $payment->transaction_reference,
                message: 'Missing Stripe PaymentIntent id for verification.',
            );
        }

        if ($payment->transaction_reference && ! hash_equals((string) $payment->transaction_reference, $intentId)) {
            return new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Failed,
                transactionReference: $payment->transaction_reference,
                message: 'Stripe PaymentIntent id mismatch.',
            );
        }

        // Browser "success" alone is never enough — always retrieve from Stripe.
        if (! ($payload['from_webhook'] ?? false) && ! ($payload['server_confirm'] ?? false)
            && empty($payload['payment_intent_id']) && empty($payload['stripe_payment_intent_id'])) {
            // Still allow retrieve by stored reference when explicitly verifying from our confirm endpoint.
        }

        try {
            $this->client()->configure($this->settings->credentials(self::IDENTIFIER));
            $remote = $this->client()->retrievePaymentIntent($intentId);
        } catch (\Throwable $exception) {
            $this->history->logGatewayError(self::IDENTIFIER, $exception->getMessage(), [
                'payment_id' => $payment->id,
                'phase' => 'verify_retrieve',
            ]);

            return new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Pending,
                transactionReference: $payment->transaction_reference,
                message: 'Unable to confirm Stripe payment status. Will rely on webhooks.',
            );
        }

        $remoteStatus = (string) ($remote['status'] ?? '');
        $meta = [
            'stripe_payment_intent_id' => $intentId,
            'stripe_intent_status' => $remoteStatus,
            'capture_status' => $remoteStatus,
            'verified_at' => now()->toIso8601String(),
        ];

        return match ($remoteStatus) {
            'succeeded' => new PaymentVerificationResult(
                successful: true,
                status: PaymentStatus::Paid,
                transactionReference: $payment->transaction_reference,
                message: 'Stripe PaymentIntent succeeded.',
                meta: $meta,
            ),
            'canceled' => new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Cancelled,
                transactionReference: $payment->transaction_reference,
                message: 'Stripe PaymentIntent was cancelled.',
                meta: $meta,
            ),
            'requires_payment_method', 'requires_action', 'requires_confirmation', 'requires_capture', 'processing' => new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Pending,
                transactionReference: $payment->transaction_reference,
                message: 'Stripe PaymentIntent is still pending.',
                meta: $meta,
            ),
            default => new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Failed,
                transactionReference: $payment->transaction_reference,
                message: 'Stripe PaymentIntent status: '.$remoteStatus,
                meta: $meta,
            ),
        };
    }

    public function refund(Payment $payment, string $amount, ?string $reason = null): RefundResult
    {
        $intentId = (string) ($payment->transaction_reference ?? $payment->meta['stripe_payment_intent_id'] ?? '');
        if ($intentId === '') {
            return new RefundResult(
                successful: false,
                status: $payment->status,
                amount: Money::of($amount),
                message: 'Stripe PaymentIntent id is missing; cannot refund.',
            );
        }

        if (! $payment->isPaid()) {
            return new RefundResult(
                successful: false,
                status: $payment->status,
                amount: Money::of($amount),
                message: 'Only succeeded Stripe payments can be refunded.',
            );
        }

        try {
            $this->client()->configure($this->settings->credentials(self::IDENTIFIER));
            $refundPayload = [
                'payment_intent' => $intentId,
                'amount' => $this->toSubunits($amount),
                'metadata' => array_filter([
                    'mgv_payment_id' => $payment->id,
                    'reason' => $reason,
                ]),
            ];
            if (filled($reason)) {
                $refundPayload['reason'] = 'requested_by_customer';
            }

            $refund = $this->client()->createRefund($refundPayload);
        } catch (\Throwable $exception) {
            $this->history->logGatewayError(self::IDENTIFIER, $exception->getMessage(), [
                'payment_id' => $payment->id,
                'phase' => 'refund',
            ]);

            return new RefundResult(
                successful: false,
                status: $payment->status,
                amount: Money::of($amount),
                message: 'Stripe refund failed.',
            );
        }

        $refundId = (string) ($refund['id'] ?? '');
        $refundStatus = (string) ($refund['status'] ?? '');

        return new RefundResult(
            successful: in_array($refundStatus, ['succeeded', 'pending', 'requires_action'], true),
            status: $payment->status,
            amount: Money::of($amount),
            refundReference: $refundId !== '' ? $refundId : null,
            message: 'Stripe refund '.$refundStatus.'.',
            meta: [
                'stripe_refund_id' => $refundId,
                'stripe_refund_status' => $refundStatus,
                'synced_at' => now()->toIso8601String(),
            ],
        );
    }

    public function handleWebhook(Request $request): WebhookResult
    {
        $credentials = $this->settings->credentials(self::IDENTIFIER);
        $secret = (string) ($credentials['webhook_secret'] ?? '');
        $signature = (string) $request->header('Stripe-Signature', '');
        $payload = $request->getContent();

        if ($secret === '' || $signature === '') {
            return new WebhookResult(handled: false, message: 'Missing Stripe webhook secret or signature.', httpStatus: 400);
        }

        try {
            $this->client()->configure($credentials);
            $event = $this->client()->constructWebhookEvent($payload, $signature, $secret);
        } catch (PaymentProcessingException $exception) {
            $this->history->logGatewayError(self::IDENTIFIER, $exception->getMessage(), [
                'phase' => 'webhook_signature',
            ]);

            return new WebhookResult(handled: false, message: 'Invalid Stripe webhook signature.', httpStatus: 400);
        } catch (\Throwable $exception) {
            $this->history->logGatewayError(self::IDENTIFIER, $exception->getMessage(), [
                'phase' => 'webhook_parse',
            ]);

            return new WebhookResult(handled: false, message: 'Invalid Stripe webhook payload.', httpStatus: 400);
        }

        $eventType = (string) ($event['type'] ?? '');
        $deliveryId = (string) ($event['id'] ?? '');
        $object = is_array($event['data']['object'] ?? null) ? $event['data']['object'] : [];

        $intentId = match ($eventType) {
            'payment_intent.succeeded',
            'payment_intent.payment_failed',
            'payment_intent.canceled' => (string) ($object['id'] ?? ''),
            'charge.refunded' => (string) ($object['payment_intent'] ?? ''),
            'refund.created', 'refund.updated' => (string) ($object['payment_intent'] ?? ''),
            default => (string) ($object['payment_intent'] ?? $object['id'] ?? ''),
        };

        $status = null;
        $message = 'Stripe webhook accepted.';
        $meta = [
            'stripe_event_type' => $eventType,
            'stripe_payment_intent_id' => $intentId !== '' ? $intentId : null,
        ];

        if ($eventType === 'payment_intent.succeeded') {
            $status = PaymentStatus::Paid;
            $message = 'Stripe payment_intent.succeeded';
            $meta['stripe_intent_status'] = 'succeeded';
            $meta['capture_status'] = 'succeeded';
        } elseif ($eventType === 'payment_intent.payment_failed') {
            $status = PaymentStatus::Failed;
            $message = (string) ($object['last_payment_error']['message'] ?? 'Stripe payment_intent.payment_failed');
            $meta['stripe_intent_status'] = 'payment_failed';
            $meta['capture_status'] = 'failed';
        } elseif ($eventType === 'payment_intent.canceled') {
            $status = PaymentStatus::Cancelled;
            $message = 'Stripe payment_intent.canceled';
            $meta['stripe_intent_status'] = 'canceled';
        } elseif (in_array($eventType, ['charge.refunded', 'refund.created', 'refund.updated'], true)) {
            $message = 'Stripe '.$eventType;
            $meta['stripe_refund_id'] = $eventType === 'charge.refunded'
                ? (string) (($object['refunds']['data'][0]['id'] ?? '') ?: ($object['id'] ?? ''))
                : (string) ($object['id'] ?? '');
            $meta['stripe_refund_status'] = $eventType === 'charge.refunded'
                ? 'succeeded'
                : (string) ($object['status'] ?? 'succeeded');
            // Prefer the individual refund amount (not cumulative amount_refunded).
            $meta['refund_amount_subunits'] = $eventType === 'charge.refunded'
                ? (int) ($object['refunds']['data'][0]['amount'] ?? 0)
                : (int) ($object['amount'] ?? 0);
            $meta['stripe_refund_id'] = $eventType === 'charge.refunded'
                ? (string) ($object['refunds']['data'][0]['id'] ?? $meta['stripe_refund_id'])
                : $meta['stripe_refund_id'];
            $status = PaymentStatus::Paid;
        }

        if ($intentId === '') {
            return new WebhookResult(
                handled: true,
                deliveryId: $deliveryId !== '' ? $deliveryId : null,
                eventType: $eventType,
                message: 'Webhook acknowledged without PaymentIntent reference.',
                httpStatus: 200,
                meta: $meta,
            );
        }

        return new WebhookResult(
            handled: true,
            deliveryId: $deliveryId !== '' ? $deliveryId : null,
            eventType: $eventType,
            transactionReference: $intentId,
            paymentStatus: $status,
            message: $message,
            meta: $meta,
        );
    }

    public function supportedCurrencies(): array
    {
        return ['USD', 'EUR', 'GBP', 'INR', 'AUD', 'CAD', 'SGD', 'AED', 'JPY', 'NZD'];
    }

    public function status(): GatewayStatus
    {
        $setting = $this->settings->for(self::IDENTIFIER);

        if (! $setting->is_enabled) {
            return GatewayStatus::Disabled;
        }

        $credentials = $setting->decryptedCredentials();
        foreach (['publishable_key', 'secret_key', 'webhook_secret'] as $required) {
            if (! filled($credentials[$required] ?? null)) {
                return GatewayStatus::Misconfigured;
            }
        }

        return GatewayStatus::Available;
    }

    private function toSubunits(string $amount): int
    {
        return (int) BigDecimal::of(Money::of($amount))
            ->multipliedBy(100)
            ->toScale(0, RoundingMode::HalfUp)
            ->toInt();
    }
}
