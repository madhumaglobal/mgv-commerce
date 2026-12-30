<?php

namespace Mgv\SamplePayment;

use App\Core\Support\Money;
use App\Modules\Payments\Contracts\PaymentGatewayInterface;
use App\Modules\Payments\Contracts\ProvidesCheckoutMethod;
use App\Modules\Payments\Data\GatewayConfigurationSchema;
use App\Modules\Payments\Data\PaymentInitiationRequest;
use App\Modules\Payments\Data\PaymentInitiationResult;
use App\Modules\Payments\Data\PaymentVerificationResult;
use App\Modules\Payments\Data\RefundResult;
use App\Modules\Payments\Data\WebhookResult;
use App\Modules\Payments\Enums\GatewayStatus;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\PaymentGatewaySettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OfflineInvoiceGateway implements PaymentGatewayInterface, ProvidesCheckoutMethod
{
    public const IDENTIFIER = 'offline_invoice';

    public const INVOICE_STATUS_PENDING = 'pending_offline_invoice';

    public const INVOICE_STATUS_PAID = 'paid_offline_invoice';

    public function __construct(
        private readonly PaymentGatewaySettingsService $settings,
    ) {}

    public function checkoutMethod(): PaymentMethod
    {
        return PaymentMethod::Offline;
    }

    public function identifier(): string
    {
        return self::IDENTIFIER;
    }

    public function name(): string
    {
        return 'Offline invoice';
    }

    public function configurationSchema(): GatewayConfigurationSchema
    {
        return new GatewayConfigurationSchema(
            fields: [],
            settingsFields: [],
            supportsTestMode: true,
            supportsLiveMode: true,
            supportsWebhooks: false,
            supportsRefunds: false,
        );
    }

    /**
     * @param  array{amount?: string, shipping_zone_id?: string|null}  $context
     */
    public function isAvailableFor(array $context = []): bool
    {
        return $this->status() === GatewayStatus::Available;
    }

    public function initiate(PaymentInitiationRequest $request): PaymentInitiationResult
    {
        if ($this->status() !== GatewayStatus::Available) {
            return new PaymentInitiationResult(
                successful: false,
                status: PaymentStatus::Failed,
                message: 'Offline invoice payments are disabled.',
            );
        }

        $reference = 'inv_'.Str::lower(Str::random(20));

        return new PaymentInitiationResult(
            successful: true,
            status: PaymentStatus::Pending,
            transactionReference: $reference,
            message: 'Offline invoice payment recorded as pending.',
            meta: [
                'offline_invoice' => true,
                'invoice_status' => self::INVOICE_STATUS_PENDING,
                'invoice_instructions' => (string) config(
                    'extensions.mgv.sample-payment.invoice_instructions',
                    'Pay by bank transfer. Reference your order number.',
                ),
                'order_status_hint' => 'placed_awaiting_offline_invoice',
            ],
        );
    }

    public function verify(Payment $payment, array $payload = []): PaymentVerificationResult
    {
        if ($payment->isPaid() && ($payment->meta['invoice_status'] ?? null) === self::INVOICE_STATUS_PAID) {
            return new PaymentVerificationResult(
                successful: true,
                status: PaymentStatus::Paid,
                transactionReference: $payment->transaction_reference,
                message: 'Offline invoice already marked paid.',
                meta: ['idempotent' => true, 'invoice_status' => self::INVOICE_STATUS_PAID],
            );
        }

        $outcome = strtolower((string) ($payload['outcome'] ?? 'paid'));

        if ($outcome === 'cancelled') {
            return new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Cancelled,
                transactionReference: $payment->transaction_reference,
                message: (string) ($payload['reason'] ?? 'Offline invoice cancelled.'),
                meta: ['invoice_status' => 'cancelled'],
            );
        }

        if ($outcome === 'failed') {
            return new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Failed,
                transactionReference: $payment->transaction_reference,
                message: (string) ($payload['reason'] ?? 'Offline invoice payment failed.'),
                meta: ['invoice_status' => 'failed'],
            );
        }

        return new PaymentVerificationResult(
            successful: true,
            status: PaymentStatus::Paid,
            transactionReference: $payment->transaction_reference,
            message: 'Offline invoice marked paid.',
            meta: [
                'invoice_status' => self::INVOICE_STATUS_PAID,
                'paid_at' => $payload['paid_at'] ?? now()->toIso8601String(),
                'paid_by' => $payload['paid_by'] ?? null,
                'notes' => $payload['notes'] ?? null,
            ],
        );
    }

    public function refund(Payment $payment, string $amount, ?string $reason = null): RefundResult
    {
        return new RefundResult(
            successful: false,
            status: $payment->status,
            amount: Money::of($amount),
            message: 'Offline invoice does not support automated refunds. Record a manual adjustment instead.',
        );
    }

    public function handleWebhook(Request $request): WebhookResult
    {
        return new WebhookResult(
            handled: false,
            message: 'Offline invoice does not accept webhooks.',
            httpStatus: 404,
        );
    }

    /**
     * @return list<string>
     */
    public function supportedCurrencies(): array
    {
        return ['USD', 'EUR', 'GBP', 'INR', 'AUD', 'CAD', 'SGD', 'AED'];
    }

    public function status(): GatewayStatus
    {
        return $this->settings->isEnabled(self::IDENTIFIER)
            ? GatewayStatus::Available
            : GatewayStatus::Disabled;
    }
}
