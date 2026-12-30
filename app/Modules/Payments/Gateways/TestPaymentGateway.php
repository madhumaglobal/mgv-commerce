<?php

namespace App\Modules\Payments\Gateways;

use App\Core\Support\Money;
use App\Modules\Payments\Contracts\PaymentGatewayInterface;
use App\Modules\Payments\Data\GatewayConfigurationField;
use App\Modules\Payments\Data\GatewayConfigurationSchema;
use App\Modules\Payments\Data\PaymentInitiationRequest;
use App\Modules\Payments\Data\PaymentInitiationResult;
use App\Modules\Payments\Data\PaymentVerificationResult;
use App\Modules\Payments\Data\RefundResult;
use App\Modules\Payments\Data\WebhookResult;
use App\Modules\Payments\Enums\GatewayStatus;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\PaymentGatewaySettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * First-party test gateway used for lifecycle automation and local development.
 * Razorpay / Stripe / Manual providers are registered separately later.
 */
class TestPaymentGateway implements PaymentGatewayInterface
{
    public const IDENTIFIER = 'test';

    public function __construct(
        private readonly PaymentGatewaySettingsService $settings,
    ) {}

    public function identifier(): string
    {
        return self::IDENTIFIER;
    }

    public function name(): string
    {
        return 'Test Gateway';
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
                    description: 'Non-secret key used by client integrations.',
                ),
                new GatewayConfigurationField(
                    key: 'secret_key',
                    label: 'Secret key',
                    type: 'string',
                    secret: true,
                    required: true,
                    description: 'Server-side secret. Never exposed in logs or admin masks.',
                ),
                new GatewayConfigurationField(
                    key: 'webhook_secret',
                    label: 'Webhook signing secret',
                    type: 'string',
                    secret: true,
                    required: true,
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
                message: 'Test gateway is not available.',
            );
        }

        $reference = 'test_txn_'.Str::lower(Str::random(24));

        return new PaymentInitiationResult(
            successful: true,
            status: PaymentStatus::Pending,
            transactionReference: $reference,
            redirectUrl: null,
            message: 'Test payment intent created.',
            meta: [
                'gateway' => self::IDENTIFIER,
                'mode' => $request->mode->value,
                'publishable_key' => $request->credentials['publishable_key'] ?? null,
            ],
        );
    }

    public function verify(Payment $payment, array $payload = []): PaymentVerificationResult
    {
        $outcome = strtolower((string) ($payload['outcome'] ?? 'paid'));

        return match ($outcome) {
            'failed' => new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Failed,
                transactionReference: $payment->transaction_reference,
                message: (string) ($payload['reason'] ?? 'Test payment failed.'),
                meta: ['outcome' => 'failed'],
            ),
            'cancelled' => new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Cancelled,
                transactionReference: $payment->transaction_reference,
                message: (string) ($payload['reason'] ?? 'Test payment cancelled.'),
                meta: ['outcome' => 'cancelled'],
            ),
            default => new PaymentVerificationResult(
                successful: true,
                status: PaymentStatus::Paid,
                transactionReference: $payment->transaction_reference,
                message: 'Test payment verified.',
                meta: ['outcome' => 'paid', 'verified_at' => now()->toIso8601String()],
            ),
        };
    }

    public function refund(Payment $payment, string $amount, ?string $reason = null): RefundResult
    {
        if (! $payment->isPaid()) {
            return new RefundResult(
                successful: false,
                status: $payment->status,
                amount: Money::of($amount),
                message: 'Only paid payments can be refunded.',
            );
        }

        $refundable = Money::subtract((string) $payment->amount, (string) $payment->refunded_amount);
        if (Money::isLessThan($refundable, Money::of($amount)) || Money::equals(Money::of($amount), Money::zero())) {
            return new RefundResult(
                successful: false,
                status: $payment->status,
                amount: Money::of($amount),
                message: 'Refund amount exceeds the refundable balance.',
            );
        }

        return new RefundResult(
            successful: true,
            status: PaymentStatus::Paid,
            amount: Money::of($amount),
            refundReference: 'test_ref_'.Str::lower(Str::random(16)),
            message: $reason ?? 'Test refund issued.',
            meta: ['refunded_at' => now()->toIso8601String()],
        );
    }

    public function handleWebhook(Request $request): WebhookResult
    {
        $credentials = $this->settings->credentials(self::IDENTIFIER);
        $secret = (string) ($credentials['webhook_secret'] ?? '');
        $signature = (string) $request->header('X-Test-Signature', '');
        $payload = $request->getContent();

        if ($secret === '' || ! hash_equals(hash_hmac('sha256', $payload, $secret), $signature)) {
            return new WebhookResult(
                handled: false,
                message: 'Invalid webhook signature.',
                httpStatus: 400,
            );
        }

        $data = $request->all();
        if ($data === []) {
            $decoded = json_decode($payload, true);
            $data = is_array($decoded) ? $decoded : [];
        }

        $deliveryId = (string) ($data['delivery_id'] ?? '');
        $eventType = (string) ($data['event'] ?? 'payment.updated');
        $reference = (string) ($data['transaction_reference'] ?? '');
        $status = PaymentStatus::tryFrom((string) ($data['status'] ?? '')) ?? PaymentStatus::Pending;

        if ($deliveryId === '' || $reference === '') {
            return new WebhookResult(
                handled: false,
                message: 'Webhook payload missing delivery_id or transaction_reference.',
                httpStatus: 422,
            );
        }

        return new WebhookResult(
            handled: true,
            deliveryId: $deliveryId,
            eventType: $eventType,
            transactionReference: $reference,
            paymentStatus: $status,
            message: 'Webhook accepted.',
            meta: [
                'reason' => $data['reason'] ?? null,
            ],
        );
    }

    public function supportedCurrencies(): array
    {
        return ['USD', 'EUR', 'GBP', 'INR', 'AUD', 'CAD'];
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
}
