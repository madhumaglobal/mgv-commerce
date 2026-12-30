<?php

namespace App\Modules\Payments\Gateways;

use App\Core\Support\Money;
use App\Modules\Payments\Contracts\PaymentGatewayInterface;
use App\Modules\Payments\Contracts\ProvidesCheckoutMethod;
use App\Modules\Payments\Contracts\RazorpayClientContract;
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
 * Official Razorpay Standard Checkout integration via PaymentGatewayInterface.
 *
 * Secrets stay server-side. Frontend success is never trusted without signature
 * verification and/or authoritative payment fetch + webhooks.
 */
class RazorpayPaymentGateway implements PaymentGatewayInterface, ProvidesCheckoutMethod
{
    public const IDENTIFIER = 'razorpay';

    public function checkoutMethod(): PaymentMethod
    {
        return PaymentMethod::Razorpay;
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

    /**
     * Resolved from the container on each call so tests can swap RazorpayClientContract.
     */
    private function client(): RazorpayClientContract
    {
        return app(RazorpayClientContract::class);
    }

    public function identifier(): string
    {
        return self::IDENTIFIER;
    }

    public function name(): string
    {
        return 'Razorpay';
    }

    public function configurationSchema(): GatewayConfigurationSchema
    {
        return new GatewayConfigurationSchema(
            fields: [
                new GatewayConfigurationField(
                    key: 'key_id',
                    label: 'Key ID',
                    type: 'string',
                    secret: false,
                    required: true,
                    description: 'Publishable Key ID from the Razorpay Dashboard (safe for Checkout.js).',
                ),
                new GatewayConfigurationField(
                    key: 'key_secret',
                    label: 'Key Secret',
                    type: 'string',
                    secret: true,
                    required: true,
                    description: 'Server-only API secret. Never sent to the browser.',
                ),
                new GatewayConfigurationField(
                    key: 'webhook_secret',
                    label: 'Webhook secret',
                    type: 'string',
                    secret: true,
                    required: true,
                    description: 'Used to verify X-Razorpay-Signature on webhook deliveries.',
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
                message: 'Razorpay is not available.',
            );
        }

        $currency = strtoupper($request->currency);
        if (! in_array($currency, $this->supportedCurrencies(), true)) {
            return new PaymentInitiationResult(
                successful: false,
                status: PaymentStatus::Failed,
                message: "Currency [{$currency}] is not supported by Razorpay in this integration.",
            );
        }

        try {
            $this->client()->configure($request->credentials);
            $amountSubunits = $this->toSubunits($request->amount);

            $order = $this->client()->createOrder([
                'receipt' => substr((string) $request->order->number, 0, 40),
                'amount' => $amountSubunits,
                'currency' => $currency,
                'notes' => [
                    'mgv_order_id' => (string) $request->order->id,
                    'mgv_order_number' => (string) $request->order->number,
                    'idempotency_key' => (string) $request->idempotencyKey,
                ],
            ]);
        } catch (\Throwable $exception) {
            $this->history->logGatewayError(self::IDENTIFIER, $exception->getMessage(), [
                'order_id' => $request->order->id,
                'phase' => 'create_order',
            ]);

            return new PaymentInitiationResult(
                successful: false,
                status: PaymentStatus::Failed,
                message: 'Unable to create Razorpay order.',
            );
        }

        $razorpayOrderId = (string) ($order['id'] ?? '');
        if ($razorpayOrderId === '') {
            return new PaymentInitiationResult(
                successful: false,
                status: PaymentStatus::Failed,
                message: 'Razorpay did not return an order id.',
            );
        }

        $keyId = (string) ($request->credentials['key_id'] ?? '');

        return new PaymentInitiationResult(
            successful: true,
            status: PaymentStatus::Pending,
            transactionReference: $razorpayOrderId,
            redirectUrl: route('storefront.checkout.payment.razorpay', $razorpayOrderId),
            message: 'Razorpay order created.',
            meta: [
                'razorpay_order_id' => $razorpayOrderId,
                'razorpay_order_status' => $order['status'] ?? 'created',
                'amount_subunits' => $amountSubunits,
                'currency' => $currency,
                'key_id' => $keyId, // publishable only
                'checkout' => [
                    'name' => (string) ($request->order->customer_name ?: config('app.name')),
                    'description' => 'Order '.$request->order->number,
                    'prefill' => [
                        'name' => (string) ($request->order->customer_name ?? ''),
                        'email' => (string) ($request->order->email ?? ''),
                        'contact' => (string) ($request->order->phone ?? ''),
                    ],
                ],
                'mode' => $request->mode->value,
            ],
        );
    }

    public function verify(Payment $payment, array $payload = []): PaymentVerificationResult
    {
        // Never trust frontend success alone — signature + live payment fetch required.
        $orderId = (string) ($payload['razorpay_order_id'] ?? $payment->transaction_reference ?? '');
        $paymentId = (string) ($payload['razorpay_payment_id'] ?? $payment->meta['razorpay_payment_id'] ?? '');
        $signature = (string) ($payload['razorpay_signature'] ?? '');

        if ($payment->isPaid()) {
            return new PaymentVerificationResult(
                successful: true,
                status: PaymentStatus::Paid,
                transactionReference: $payment->transaction_reference,
                message: 'Payment already captured.',
                meta: ['idempotent' => true],
            );
        }

        if ($orderId === '' || $paymentId === '') {
            return new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Pending,
                transactionReference: $payment->transaction_reference,
                message: 'Missing Razorpay payment identifiers for verification.',
            );
        }

        // Official docs: verify using the order_id stored on the server, not a client-supplied value alone.
        if ($payment->transaction_reference && ! hash_equals((string) $payment->transaction_reference, $orderId)) {
            return new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Failed,
                transactionReference: $payment->transaction_reference,
                message: 'Razorpay order id mismatch.',
            );
        }

        try {
            $credentials = $this->settings->credentials(self::IDENTIFIER);
            $this->client()->configure($credentials);

            if ($signature !== '') {
                $this->client()->verifyPaymentSignature([
                    'razorpay_order_id' => $orderId,
                    'razorpay_payment_id' => $paymentId,
                    'razorpay_signature' => $signature,
                ]);
            } elseif (! ($payload['from_webhook'] ?? false)) {
                return new PaymentVerificationResult(
                    successful: false,
                    status: PaymentStatus::Pending,
                    transactionReference: $payment->transaction_reference,
                    message: 'Payment signature is required for browser callbacks.',
                );
            }

            $remote = $this->client()->fetchPayment($paymentId);
        } catch (PaymentProcessingException $exception) {
            $this->history->logGatewayError(self::IDENTIFIER, $exception->getMessage(), [
                'payment_id' => $payment->id,
                'phase' => 'verify',
            ]);

            return new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Failed,
                transactionReference: $payment->transaction_reference,
                message: 'Razorpay verification failed.',
            );
        } catch (\Throwable $exception) {
            $this->history->logGatewayError(self::IDENTIFIER, $exception->getMessage(), [
                'payment_id' => $payment->id,
                'phase' => 'verify_fetch',
            ]);

            return new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Pending,
                transactionReference: $payment->transaction_reference,
                message: 'Unable to confirm Razorpay payment status. Will rely on webhooks.',
            );
        }

        $remoteStatus = strtolower((string) ($remote['status'] ?? ''));
        $remoteOrderId = (string) ($remote['order_id'] ?? '');

        if ($remoteOrderId !== '' && $payment->transaction_reference
            && ! hash_equals((string) $payment->transaction_reference, $remoteOrderId)) {
            return new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Failed,
                transactionReference: $payment->transaction_reference,
                message: 'Fetched Razorpay payment does not belong to this order.',
            );
        }

        $meta = [
            'razorpay_payment_id' => $paymentId,
            'razorpay_payment_status' => $remoteStatus,
            'capture_status' => $remoteStatus,
            'method' => $remote['method'] ?? null,
            'verified_at' => now()->toIso8601String(),
        ];

        return match ($remoteStatus) {
            'captured' => new PaymentVerificationResult(
                successful: true,
                status: PaymentStatus::Paid,
                transactionReference: $payment->transaction_reference,
                message: 'Razorpay payment captured.',
                meta: $meta,
            ),
            'authorized' => new PaymentVerificationResult(
                successful: true,
                status: PaymentStatus::Authorized,
                transactionReference: $payment->transaction_reference,
                message: 'Razorpay payment authorized; awaiting capture.',
                meta: $meta,
            ),
            'failed' => new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Failed,
                transactionReference: $payment->transaction_reference,
                message: (string) ($remote['error_description'] ?? 'Razorpay payment failed.'),
                meta: $meta,
            ),
            default => new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Pending,
                transactionReference: $payment->transaction_reference,
                message: 'Razorpay payment is still pending.',
                meta: $meta,
            ),
        };
    }

    public function refund(Payment $payment, string $amount, ?string $reason = null): RefundResult
    {
        $paymentId = (string) ($payment->meta['razorpay_payment_id'] ?? '');
        if ($paymentId === '') {
            return new RefundResult(
                successful: false,
                status: $payment->status,
                amount: Money::of($amount),
                message: 'Razorpay payment id is missing; cannot refund.',
            );
        }

        if (! $payment->isPaid()) {
            return new RefundResult(
                successful: false,
                status: $payment->status,
                amount: Money::of($amount),
                message: 'Only captured Razorpay payments can be refunded.',
            );
        }

        try {
            $this->client()->configure($this->settings->credentials(self::IDENTIFIER));
            $refund = $this->client()->refundPayment($paymentId, [
                'amount' => $this->toSubunits($amount),
                'speed' => 'normal',
                'notes' => array_filter([
                    'reason' => $reason,
                    'mgv_payment_id' => $payment->id,
                    'razorpay_order_id' => (string) $payment->transaction_reference,
                ]),
            ]);
        } catch (\Throwable $exception) {
            $this->history->logGatewayError(self::IDENTIFIER, $exception->getMessage(), [
                'payment_id' => $payment->id,
                'phase' => 'refund',
            ]);

            return new RefundResult(
                successful: false,
                status: $payment->status,
                amount: Money::of($amount),
                message: 'Razorpay refund failed.',
            );
        }

        $refundId = (string) ($refund['id'] ?? '');
        $refundStatus = strtolower((string) ($refund['status'] ?? ''));

        return new RefundResult(
            successful: in_array($refundStatus, ['processed', 'pending'], true),
            status: $payment->status,
            amount: Money::of($amount),
            refundReference: $refundId !== '' ? $refundId : null,
            message: 'Razorpay refund '.$refundStatus.'.',
            meta: [
                'razorpay_refund_id' => $refundId,
                'razorpay_refund_status' => $refundStatus,
                'synced_at' => now()->toIso8601String(),
            ],
        );
    }

    public function handleWebhook(Request $request): WebhookResult
    {
        $credentials = $this->settings->credentials(self::IDENTIFIER);
        $secret = (string) ($credentials['webhook_secret'] ?? '');
        $signature = (string) $request->header('X-Razorpay-Signature', '');
        $payload = $request->getContent();

        if ($secret === '' || $signature === '') {
            return new WebhookResult(handled: false, message: 'Missing webhook secret or signature.', httpStatus: 400);
        }

        try {
            $this->client()->configure($credentials);
            $this->client()->verifyWebhookSignature($payload, $signature, $secret);
        } catch (\Throwable $exception) {
            $this->history->logGatewayError(self::IDENTIFIER, $exception->getMessage(), [
                'phase' => 'webhook_signature',
            ]);

            return new WebhookResult(handled: false, message: 'Invalid Razorpay webhook signature.', httpStatus: 400);
        }

        $data = json_decode($payload, true);
        if (! is_array($data)) {
            return new WebhookResult(handled: false, message: 'Invalid webhook JSON.', httpStatus: 422);
        }

        $event = (string) ($data['event'] ?? '');
        $paymentEntity = $data['payload']['payment']['entity'] ?? null;
        $refundEntity = $data['payload']['refund']['entity'] ?? null;

        $orderId = is_array($paymentEntity) ? (string) ($paymentEntity['order_id'] ?? '') : '';
        if ($orderId === '' && is_array($refundEntity)) {
            $orderId = (string) ($refundEntity['notes']['razorpay_order_id'] ?? '');
        }

        $paymentId = is_array($paymentEntity)
            ? (string) ($paymentEntity['id'] ?? '')
            : (string) ($refundEntity['payment_id'] ?? '');

        if ($orderId === '' && $paymentId !== '') {
            $matched = Payment::query()
                ->where('gateway', self::IDENTIFIER)
                ->where('meta->razorpay_payment_id', $paymentId)
                ->first();
            $orderId = (string) ($matched?->transaction_reference ?? '');
        }

        $deliveryId = (string) ($data['id'] ?? '');
        if ($deliveryId === '') {
            $deliveryId = hash('sha256', $event.'|'.$paymentId.'|'.($data['created_at'] ?? '').'|'.substr($payload, 0, 200));
        }

        $status = null;
        $message = 'Razorpay webhook accepted.';
        $meta = [
            'razorpay_payment_id' => $paymentId !== '' ? $paymentId : null,
            'event' => $event,
        ];

        if ($event === 'payment.captured' && is_array($paymentEntity)) {
            $status = PaymentStatus::Paid;
            $message = 'Razorpay payment.captured';
            $meta['capture_status'] = 'captured';
            $meta['razorpay_payment_status'] = 'captured';
        } elseif ($event === 'payment.failed' && is_array($paymentEntity)) {
            $status = PaymentStatus::Failed;
            $message = (string) ($paymentEntity['error_description'] ?? 'Razorpay payment.failed');
            $meta['capture_status'] = 'failed';
            $meta['razorpay_payment_status'] = 'failed';
        } elseif ($event === 'refund.processed' && is_array($refundEntity)) {
            $message = 'Razorpay refund.processed';
            $meta['razorpay_refund_id'] = $refundEntity['id'] ?? null;
            $meta['razorpay_refund_status'] = $refundEntity['status'] ?? 'processed';
            $meta['refund_amount_subunits'] = $refundEntity['amount'] ?? null;
            // Keep payment paid; refund amounts sync through PaymentProcessor meta handling.
            $status = PaymentStatus::Paid;
        } elseif ($event === 'payment.authorized' && is_array($paymentEntity)) {
            $status = PaymentStatus::Authorized;
            $message = 'Razorpay payment.authorized';
            $meta['capture_status'] = 'authorized';
        }

        if ($orderId === '') {
            return new WebhookResult(
                handled: true,
                deliveryId: $deliveryId,
                eventType: $event,
                message: 'Webhook acknowledged without matching order reference.',
                httpStatus: 200,
                meta: $meta,
            );
        }

        return new WebhookResult(
            handled: true,
            deliveryId: $deliveryId,
            eventType: $event,
            transactionReference: $orderId,
            paymentStatus: $status,
            message: $message,
            meta: $meta,
        );
    }

    public function supportedCurrencies(): array
    {
        // Razorpay supports many currencies; MGV v1 enables the common commerce set.
        return ['INR', 'USD', 'EUR', 'GBP', 'AED', 'SGD', 'AUD', 'CAD', 'MYR'];
    }

    public function status(): GatewayStatus
    {
        $setting = $this->settings->for(self::IDENTIFIER);

        if (! $setting->is_enabled) {
            return GatewayStatus::Disabled;
        }

        $credentials = $setting->decryptedCredentials();
        foreach (['key_id', 'key_secret', 'webhook_secret'] as $required) {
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
