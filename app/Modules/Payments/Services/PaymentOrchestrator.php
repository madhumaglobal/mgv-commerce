<?php

namespace App\Modules\Payments\Services;

use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Contracts\PaymentGatewayRegistryContract;
use App\Modules\Payments\Contracts\PaymentOrchestratorContract;
use App\Modules\Payments\Contracts\PaymentProcessorContract;
use App\Modules\Payments\Contracts\ProvidesCheckoutMethod;
use App\Modules\Payments\Data\PaymentIntent;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Gateways\CodPaymentGateway;
use App\Modules\Payments\Gateways\RazorpayPaymentGateway;
use App\Modules\Payments\Gateways\SimulatedCardGateway;
use App\Modules\Payments\Gateways\StripePaymentGateway;
use App\Modules\Payments\Models\Payment;
use App\Modules\Store\Contracts\StoreSettingsContract;
use InvalidArgumentException;

/**
 * Checkout-facing facade over PaymentProcessor. Controllers must not call gateways.
 * Available methods are discovered from PaymentGatewayRegistry (core + extensions).
 */
class PaymentOrchestrator implements PaymentOrchestratorContract
{
    public function __construct(
        private readonly PaymentProcessorContract $processor,
        private readonly PaymentGatewayRegistryContract $gateways,
    ) {}

    /**
     * @param  array{amount?: string, shipping_zone_id?: string|null}  $context
     * @return list<PaymentMethod>
     */
    public function availableMethods(array $context = []): array
    {
        $flags = $this->orderPaymentFlags();
        $methods = [];

        foreach ($this->gateways->all() as $gateway) {
            if (! $gateway instanceof ProvidesCheckoutMethod) {
                continue;
            }

            $method = $gateway->checkoutMethod();

            if (! $this->storeAllowsMethod($method, $flags)) {
                continue;
            }

            if (! $gateway->isAvailableFor($context)) {
                continue;
            }

            if (! in_array($method, $methods, true)) {
                $methods[] = $method;
            }
        }

        return $methods;
    }

    public function createIntent(Order $order, PaymentMethod $method): PaymentIntent
    {
        $context = [
            'amount' => (string) $order->grand_total,
            'shipping_zone_id' => $order->shipping_snapshot['zone_id'] ?? null,
        ];

        if (! in_array($method, $this->availableMethods($context), true)) {
            throw new InvalidArgumentException('Selected payment method is not available.');
        }

        $gateway = $this->gatewayForMethod($method, $context);
        $payment = $this->processor->initiate(
            order: $order,
            gateway: $gateway,
            idempotencyKey: 'order-'.$order->id.'-'.$gateway,
            metadata: [
                'source' => 'checkout',
                'shipping_zone_id' => $context['shipping_zone_id'],
            ],
        );

        return $this->toIntent($payment);
    }

    public function confirm(Payment|string $payment): PaymentIntent
    {
        $record = $this->resolve($payment);

        if (in_array($record->gateway, [RazorpayPaymentGateway::IDENTIFIER, StripePaymentGateway::IDENTIFIER], true)) {
            throw new InvalidArgumentException('Online gateway payments must be confirmed with a verified provider payload.');
        }

        $this->processor->verify($record, ['outcome' => 'paid']);

        return $this->toIntent($this->resolve($record->id));
    }

    public function cancel(Payment|string $payment, ?string $reason = null): PaymentIntent
    {
        $record = $this->processor->markCancelled($payment, $reason);

        return $this->toIntent($record);
    }

    public function fail(Payment|string $payment, ?string $reason = null): PaymentIntent
    {
        $record = $this->processor->markFailed($payment, $reason);

        return $this->toIntent($record);
    }

    public function findByIntentId(string $intentId): ?Payment
    {
        return $this->processor->findByIntentId($intentId)
            ?? $this->processor->findByTransactionReference($intentId);
    }

    /**
     * @param  array{amount?: string, shipping_zone_id?: string|null}  $context
     */
    private function gatewayForMethod(PaymentMethod $method, array $context = []): string
    {
        foreach ($this->gateways->all() as $gateway) {
            if (! $gateway instanceof ProvidesCheckoutMethod) {
                continue;
            }

            if ($gateway->checkoutMethod() !== $method) {
                continue;
            }

            if (! $gateway->isAvailableFor($context)) {
                continue;
            }

            return $gateway->identifier();
        }

        return match ($method) {
            PaymentMethod::Cod => CodPaymentGateway::IDENTIFIER,
            PaymentMethod::Card => SimulatedCardGateway::IDENTIFIER,
            PaymentMethod::Razorpay => RazorpayPaymentGateway::IDENTIFIER,
            PaymentMethod::Stripe => StripePaymentGateway::IDENTIFIER,
            PaymentMethod::Offline => throw new InvalidArgumentException('No offline payment gateway is registered.'),
            PaymentMethod::Cash, PaymentMethod::Upi, PaymentMethod::CardMachine => throw new InvalidArgumentException('Counter payments are not available at checkout.'),
        };
    }

    private function toIntent(Payment $payment): PaymentIntent
    {
        $redirect = $payment->meta['redirect_url'] ?? null;

        if (! $redirect && $payment->gateway === SimulatedCardGateway::IDENTIFIER && $payment->isPending()) {
            $redirect = route('storefront.checkout.payment.simulate', $payment->intent_id);
        }

        if (! $redirect && $payment->gateway === RazorpayPaymentGateway::IDENTIFIER && $payment->isPending()) {
            $redirect = route('storefront.checkout.payment.razorpay', $payment->intent_id);
        }

        if (! $redirect && $payment->gateway === StripePaymentGateway::IDENTIFIER && $payment->isPending()) {
            $redirect = route('storefront.checkout.payment.stripe', $payment->intent_id);
        }

        return new PaymentIntent(
            payment: $payment,
            method: $payment->method,
            status: $payment->status,
            amount: (string) $payment->amount,
            redirectUrl: is_string($redirect) ? $redirect : null,
            meta: $payment->meta ?? [],
        );
    }

    private function resolve(Payment|string $payment): Payment
    {
        if ($payment instanceof Payment) {
            return $payment->fresh() ?? $payment;
        }

        $record = Payment::query()->whereKey($payment)->first()
            ?? $this->findByIntentId($payment);

        if (! $record) {
            throw new InvalidArgumentException('Payment was not found.');
        }

        return $record;
    }

    /**
     * @param  array<string, mixed>  $flags
     */
    private function storeAllowsMethod(PaymentMethod $method, array $flags): bool
    {
        return match ($method) {
            PaymentMethod::Cod => (bool) ($flags['allow_cod'] ?? true),
            PaymentMethod::Card => (bool) ($flags['allow_card'] ?? true),
            PaymentMethod::Razorpay => (bool) ($flags['allow_razorpay'] ?? true),
            PaymentMethod::Stripe => (bool) ($flags['allow_stripe'] ?? true),
            PaymentMethod::Offline => (bool) ($flags['allow_offline'] ?? true),
            PaymentMethod::Cash, PaymentMethod::Upi, PaymentMethod::CardMachine => false,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function orderPaymentFlags(): array
    {
        try {
            $orders = app(StoreSettingsContract::class)->current()->orders;

            return [
                'allow_cod' => (bool) ($orders['allow_cod'] ?? true),
                'allow_card' => (bool) ($orders['allow_card'] ?? true),
                'allow_razorpay' => (bool) ($orders['allow_razorpay'] ?? true),
                'allow_stripe' => (bool) ($orders['allow_stripe'] ?? true),
                'allow_offline' => (bool) ($orders['allow_offline'] ?? true),
            ];
        } catch (\Throwable) {
            return [
                'allow_cod' => true,
                'allow_card' => true,
                'allow_razorpay' => true,
                'allow_stripe' => true,
                'allow_offline' => true,
            ];
        }
    }
}
