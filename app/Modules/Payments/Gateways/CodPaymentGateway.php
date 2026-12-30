<?php

namespace App\Modules\Payments\Gateways;

use App\Core\Support\Money;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Contracts\PaymentGatewayInterface;
use App\Modules\Payments\Contracts\ProvidesCheckoutMethod;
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
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\PaymentGatewaySettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CodPaymentGateway implements PaymentGatewayInterface, ProvidesCheckoutMethod
{
    public function checkoutMethod(): PaymentMethod
    {
        return PaymentMethod::Cod;
    }

    public const IDENTIFIER = 'cod';

    public const COD_STATUS_AWAITING = 'awaiting_collection';

    public const COD_STATUS_COLLECTED = 'collected';

    public const COD_STATUS_SETTLED = 'settled';

    public function __construct(
        private readonly PaymentGatewaySettingsService $settings,
    ) {}

    public function identifier(): string
    {
        return self::IDENTIFIER;
    }

    public function name(): string
    {
        return 'Cash on Delivery';
    }

    public function configurationSchema(): GatewayConfigurationSchema
    {
        return new GatewayConfigurationSchema(
            fields: [],
            settingsFields: [
                new GatewayConfigurationField(
                    key: 'max_order_amount',
                    label: 'Maximum order amount',
                    type: 'string',
                    secret: false,
                    required: false,
                    description: 'Optional. Leave blank for no limit. Compared against order grand total (same currency scale).',
                ),
                new GatewayConfigurationField(
                    key: 'allowed_shipping_zone_ids',
                    label: 'Allowed shipping zone IDs',
                    type: 'string',
                    secret: false,
                    required: false,
                    description: 'Optional comma-separated shipping zone ULIDs. Empty = all zones.',
                ),
            ],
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
        if ($this->status() !== GatewayStatus::Available) {
            return false;
        }

        $settings = $this->operationalSettings();
        $max = $settings['max_order_amount'] ?? null;

        if (filled($max) && isset($context['amount'])
            && Money::compare((string) $context['amount'], Money::of((string) $max)) > 0) {
            return false;
        }

        $allowedZones = $this->allowedZoneIds($settings);
        if ($allowedZones === []) {
            return true;
        }

        $zoneId = $context['shipping_zone_id'] ?? null;
        if (! filled($zoneId)) {
            // Zone restriction configured but zone unknown yet — keep visible; initiate enforces.
            return true;
        }

        return in_array((string) $zoneId, $allowedZones, true);
    }

    public function initiate(PaymentInitiationRequest $request): PaymentInitiationResult
    {
        if ($this->status() !== GatewayStatus::Available) {
            return new PaymentInitiationResult(
                successful: false,
                status: PaymentStatus::Failed,
                message: 'Cash on delivery is disabled.',
            );
        }

        $zoneId = $request->order->shipping_snapshot['zone_id']
            ?? $request->metadata['shipping_zone_id']
            ?? null;

        if (! $this->isAvailableFor([
            'amount' => $request->amount,
            'shipping_zone_id' => $zoneId,
        ])) {
            return new PaymentInitiationResult(
                successful: false,
                status: PaymentStatus::Failed,
                message: $this->unavailabilityMessage($request->order, (string) $request->amount, $zoneId),
            );
        }

        // When zones are restricted, require a matching zone at initiation time.
        $allowedZones = $this->allowedZoneIds($this->operationalSettings());
        if ($allowedZones !== [] && (! filled($zoneId) || ! in_array((string) $zoneId, $allowedZones, true))) {
            return new PaymentInitiationResult(
                successful: false,
                status: PaymentStatus::Failed,
                message: 'Cash on delivery is not available for the selected shipping zone.',
            );
        }

        return new PaymentInitiationResult(
            successful: true,
            status: PaymentStatus::Pending,
            transactionReference: 'cod_'.Str::lower(Str::random(20)),
            message: 'Cash on delivery payment recorded as awaiting collection.',
            meta: [
                'collected_on_delivery' => true,
                'cod_status' => self::COD_STATUS_AWAITING,
                'shipping_zone_id' => $zoneId,
                'order_status_hint' => 'placed_awaiting_cod_collection',
            ],
        );
    }

    public function verify(Payment $payment, array $payload = []): PaymentVerificationResult
    {
        if ($payment->isPaid() && ($payment->meta['cod_status'] ?? null) === self::COD_STATUS_COLLECTED) {
            return new PaymentVerificationResult(
                successful: true,
                status: PaymentStatus::Paid,
                transactionReference: $payment->transaction_reference,
                message: 'COD already collected.',
                meta: ['idempotent' => true, 'cod_status' => self::COD_STATUS_COLLECTED],
            );
        }

        $outcome = strtolower((string) ($payload['outcome'] ?? 'collected'));

        if ($outcome === 'cancelled') {
            return new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Cancelled,
                transactionReference: $payment->transaction_reference,
                message: (string) ($payload['reason'] ?? 'COD cancelled.'),
                meta: ['cod_status' => 'cancelled'],
            );
        }

        if ($outcome === 'failed') {
            return new PaymentVerificationResult(
                successful: false,
                status: PaymentStatus::Failed,
                transactionReference: $payment->transaction_reference,
                message: (string) ($payload['reason'] ?? 'COD collection failed.'),
                meta: ['cod_status' => 'failed'],
            );
        }

        return new PaymentVerificationResult(
            successful: true,
            status: PaymentStatus::Paid,
            transactionReference: $payment->transaction_reference,
            message: 'COD payment collected.',
            meta: [
                'cod_status' => self::COD_STATUS_COLLECTED,
                'collected_at' => $payload['collected_at'] ?? now()->toIso8601String(),
                'collected_by' => $payload['collected_by'] ?? null,
                'collection_notes' => $payload['notes'] ?? null,
            ],
        );
    }

    public function refund(Payment $payment, string $amount, ?string $reason = null): RefundResult
    {
        return new RefundResult(
            successful: false,
            status: $payment->status,
            amount: Money::of($amount),
            message: 'Cash on delivery does not support automated refunds. Record a manual adjustment instead.',
        );
    }

    public function handleWebhook(Request $request): WebhookResult
    {
        return new WebhookResult(
            handled: false,
            message: 'Cash on delivery does not accept webhooks.',
            httpStatus: 404,
        );
    }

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

    /**
     * @return array<string, mixed>
     */
    public function operationalSettings(): array
    {
        return $this->settings->for(self::IDENTIFIER)->settings ?? [];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return list<string>
     */
    private function allowedZoneIds(array $settings): array
    {
        $raw = $settings['allowed_shipping_zone_ids'] ?? [];

        if (is_string($raw)) {
            $raw = array_filter(array_map('trim', explode(',', $raw)));
        }

        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_filter(array_map('strval', $raw)));
    }

    private function unavailabilityMessage(Order $order, string $amount, mixed $zoneId): string
    {
        $settings = $this->operationalSettings();
        $max = $settings['max_order_amount'] ?? null;

        if (filled($max) && Money::compare($amount, Money::of((string) $max)) > 0) {
            return "Cash on delivery is limited to orders up to {$max}.";
        }

        return 'Cash on delivery is not available for this order.';
    }
}
