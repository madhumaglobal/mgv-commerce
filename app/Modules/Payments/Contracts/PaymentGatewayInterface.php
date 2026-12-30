<?php

namespace App\Modules\Payments\Contracts;

use App\Modules\Payments\Data\GatewayConfigurationSchema;
use App\Modules\Payments\Data\PaymentInitiationRequest;
use App\Modules\Payments\Data\PaymentInitiationResult;
use App\Modules\Payments\Data\PaymentVerificationResult;
use App\Modules\Payments\Data\RefundResult;
use App\Modules\Payments\Data\WebhookResult;
use App\Modules\Payments\Enums\GatewayStatus;
use App\Modules\Payments\Models\Payment;
use Illuminate\Http\Request;

/**
 * Provider-independent payment gateway extension contract.
 *
 * Gateways register through PaymentGatewayRegistry and are orchestrated by
 * PaymentProcessor — never invoked directly from checkout controllers.
 */
interface PaymentGatewayInterface
{
    public function identifier(): string;

    public function name(): string;

    public function configurationSchema(): GatewayConfigurationSchema;

    public function initiate(PaymentInitiationRequest $request): PaymentInitiationResult;

    public function verify(Payment $payment, array $payload = []): PaymentVerificationResult;

    public function refund(Payment $payment, string $amount, ?string $reason = null): RefundResult;

    public function handleWebhook(Request $request): WebhookResult;

    /**
     * @return list<string> ISO 4217 currency codes
     */
    public function supportedCurrencies(): array;

    public function status(): GatewayStatus;
}
