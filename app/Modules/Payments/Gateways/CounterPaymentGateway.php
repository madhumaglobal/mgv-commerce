<?php

namespace App\Modules\Payments\Gateways;

use App\Core\Support\Money;
use App\Modules\Payments\Contracts\PaymentGatewayInterface;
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
 * Records money taken in person. It does not implement ProvidesCheckoutMethod, so it is never offered on the website.
 */
class CounterPaymentGateway implements PaymentGatewayInterface
{
    public const IDENTIFIER = 'counter';

    public function __construct(
        private readonly PaymentGatewaySettingsService $settings,
    ) {}

    public function identifier(): string
    {
        return self::IDENTIFIER;
    }

    public function name(): string
    {
        return 'Counter payments';
    }

    public function configurationSchema(): GatewayConfigurationSchema
    {
        return new GatewayConfigurationSchema(
            fields: [],
            settingsFields: [],
            supportsTestMode: true,
            supportsLiveMode: true,
            supportsWebhooks: false,
            supportsRefunds: true,
        );
    }

    public function initiate(PaymentInitiationRequest $request): PaymentInitiationResult
    {
        return new PaymentInitiationResult(
            successful: true,
            status: PaymentStatus::Pending,
            transactionReference: 'counter_'.Str::lower(Str::random(20)),
            message: 'Counter payment started.',
            meta: ['reference' => $request->metadata['reference'] ?? null],
        );
    }

    public function verify(Payment $payment, array $payload = []): PaymentVerificationResult
    {
        return new PaymentVerificationResult(
            successful: true,
            status: PaymentStatus::Paid,
            transactionReference: $payment->transaction_reference,
            message: 'Payment received at the counter.',
            meta: ['received_by' => $payload['received_by'] ?? null],
        );
    }

    public function refund(Payment $payment, string $amount, ?string $reason = null): RefundResult
    {
        return new RefundResult(
            successful: true,
            status: PaymentStatus::Refunded,
            amount: Money::of($amount),
            refundReference: 'counter_refund_'.Str::lower(Str::random(16)),
            message: 'Refund recorded. Return the money to the customer in person.',
            meta: ['reason' => $reason],
        );
    }

    public function handleWebhook(Request $request): WebhookResult
    {
        return new WebhookResult(
            handled: false,
            message: 'Counter payments do not accept webhooks.',
            httpStatus: 404,
        );
    }

    public function supportedCurrencies(): array
    {
        return array_keys(config('mgv_currencies'));
    }

    public function status(): GatewayStatus
    {
        return $this->settings->isEnabled(self::IDENTIFIER)
            ? GatewayStatus::Available
            : GatewayStatus::Disabled;
    }
}
