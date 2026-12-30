<?php

namespace App\Modules\Payments\Gateways;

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

/**
 * Checkout-facing card simulator. Prefer TestPaymentGateway for extension lifecycle tests.
 */
class SimulatedCardGateway implements PaymentGatewayInterface, ProvidesCheckoutMethod
{
    public const IDENTIFIER = 'simulated';

    public function __construct(
        private readonly PaymentGatewaySettingsService $settings,
    ) {}

    public function checkoutMethod(): PaymentMethod
    {
        return PaymentMethod::Card;
    }

    /**
     * @param  array{amount?: string, shipping_zone_id?: string|null}  $context
     */
    public function isAvailableFor(array $context = []): bool
    {
        return $this->status() === GatewayStatus::Available;
    }

    public function identifier(): string
    {
        return self::IDENTIFIER;
    }

    public function name(): string
    {
        return 'Simulated Card';
    }

    public function configurationSchema(): GatewayConfigurationSchema
    {
        return new GatewayConfigurationSchema(
            fields: [],
            supportsTestMode: true,
            supportsLiveMode: false,
            supportsWebhooks: false,
            supportsRefunds: false,
        );
    }

    public function initiate(PaymentInitiationRequest $request): PaymentInitiationResult
    {
        $reference = 'sim_'.Str::lower(Str::random(24));

        return new PaymentInitiationResult(
            successful: true,
            status: PaymentStatus::Pending,
            transactionReference: $reference,
            redirectUrl: route('storefront.checkout.payment.simulate', $reference),
            message: 'Simulated card intent created.',
            meta: ['requires_capture' => true],
        );
    }

    public function verify(Payment $payment, array $payload = []): PaymentVerificationResult
    {
        $outcome = strtolower((string) ($payload['outcome'] ?? 'paid'));

        return match ($outcome) {
            'failed' => new PaymentVerificationResult(false, PaymentStatus::Failed, $payment->transaction_reference, 'Payment declined'),
            'cancelled' => new PaymentVerificationResult(false, PaymentStatus::Cancelled, $payment->transaction_reference, 'Payment cancelled'),
            default => new PaymentVerificationResult(
                true,
                PaymentStatus::Paid,
                $payment->transaction_reference,
                'Simulated card captured.',
                ['capture_source' => 'server_confirm'],
            ),
        };
    }

    public function refund(Payment $payment, string $amount, ?string $reason = null): RefundResult
    {
        return new RefundResult(false, $payment->status, Money::of($amount), message: 'Simulated card does not support refunds.');
    }

    public function handleWebhook(Request $request): WebhookResult
    {
        return new WebhookResult(false, message: 'Simulated card does not accept webhooks.', httpStatus: 404);
    }

    public function supportedCurrencies(): array
    {
        return ['USD', 'EUR', 'GBP', 'INR'];
    }

    public function status(): GatewayStatus
    {
        return $this->settings->isEnabled(self::IDENTIFIER)
            ? GatewayStatus::Available
            : GatewayStatus::Disabled;
    }
}
