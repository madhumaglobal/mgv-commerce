<?php

namespace App\Modules\Checkout\Http\Controllers\Storefront;

use App\Core\Themes\Concerns\RendersTheme;
use App\Http\Controllers\Controller;
use App\Modules\Checkout\Services\CheckoutService;
use App\Modules\Payments\Contracts\PaymentOrchestratorContract;
use App\Modules\Payments\Contracts\PaymentProcessorContract;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Exceptions\PaymentProcessingException;
use App\Modules\Payments\Gateways\RazorpayPaymentGateway;
use App\Modules\Payments\Gateways\SimulatedCardGateway;
use App\Modules\Payments\Gateways\StripePaymentGateway;
use App\Modules\Payments\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class PaymentController extends Controller
{
    use RendersTheme;

    public const SESSION_PAYMENT_INTENTS_KEY = 'mgv.checkout.payment_intents';

    public function __construct(
        private readonly PaymentOrchestratorContract $payments,
        private readonly PaymentProcessorContract $processor,
        private readonly CheckoutService $checkout,
    ) {}

    public function simulate(Request $request, string $intent): View|RedirectResponse
    {
        $payment = $this->payments->findByIntentId($intent);
        if (! $payment || $payment->gateway !== SimulatedCardGateway::IDENTIFIER) {
            abort(404);
        }

        $this->assertSessionOwnsPayment($request, $payment);

        $payment->load('order');

        if (! $payment->isPending()) {
            return redirect()->route('storefront.checkout.confirmation', $payment->order);
        }

        return $this->themeView('pages.checkout-payment', [
            'payment' => $payment,
            'order' => $payment->order,
            'seo' => [
                'title' => 'Complete payment',
                'description' => 'Simulate card capture for order '.$payment->order->number,
            ],
        ]);
    }

    public function razorpay(Request $request, string $intent): View|RedirectResponse
    {
        $payment = $this->payments->findByIntentId($intent);
        if (! $payment || $payment->gateway !== RazorpayPaymentGateway::IDENTIFIER) {
            abort(404);
        }

        $this->assertSessionOwnsPayment($request, $payment);

        $payment->load('order');

        if (! $payment->isPending()) {
            return redirect()->route('storefront.checkout.confirmation', $payment->order);
        }

        return $this->themeView('pages.checkout-razorpay', [
            'payment' => $payment,
            'order' => $payment->order,
            'checkout' => $payment->meta['checkout'] ?? [],
            'keyId' => $payment->meta['key_id'] ?? null,
            'razorpayOrderId' => $payment->transaction_reference,
            'amountSubunits' => $payment->meta['amount_subunits'] ?? null,
            'currency' => $payment->meta['currency'] ?? $payment->currency,
            'seo' => [
                'title' => 'Pay with Razorpay',
                'description' => 'Secure checkout for order '.$payment->order->number,
            ],
        ]);
    }

    /**
     * Browser callback after Razorpay Checkout. Marks paid only after server-side
     * signature verification + payment fetch — never because the browser returned.
     */
    public function razorpayVerify(Request $request, string $intent): RedirectResponse
    {
        $payment = $this->payments->findByIntentId($intent);
        if (! $payment || $payment->gateway !== RazorpayPaymentGateway::IDENTIFIER) {
            abort(404);
        }

        $this->assertSessionOwnsPayment($request, $payment);

        $validated = $request->validate([
            'razorpay_payment_id' => ['required', 'string', 'max:64'],
            'razorpay_order_id' => ['required', 'string', 'max:64'],
            'razorpay_signature' => ['required', 'string', 'max:128'],
        ]);

        try {
            $result = $this->processor->verify($payment, $validated);
        } catch (PaymentProcessingException $exception) {
            return redirect()
                ->route('storefront.checkout.payment.razorpay', $intent)
                ->withErrors(['payment' => $exception->getMessage()]);
        }

        $this->rememberOrder($request, $payment->order_id);
        $this->checkout->applyPaymentOutcome($payment->order->fresh() ?? $payment->order, $result->status);

        if ($result->status === PaymentStatus::Paid) {
            return redirect()
                ->route('storefront.checkout.confirmation', $payment->order_id)
                ->with('status', 'Payment verified with Razorpay.');
        }

        if ($result->status === PaymentStatus::Failed) {
            return redirect()
                ->route('storefront.checkout.payment.failed', $intent)
                ->with('status', $result->message ?? 'Payment failed.');
        }

        return redirect()
            ->route('storefront.checkout.confirmation', $payment->order_id)
            ->with('status', $result->message ?? 'Payment is still pending confirmation.');
    }

    public function stripe(Request $request, string $intent): View|RedirectResponse
    {
        $payment = $this->payments->findByIntentId($intent);
        if (! $payment || $payment->gateway !== StripePaymentGateway::IDENTIFIER) {
            abort(404);
        }

        $this->assertSessionOwnsPayment($request, $payment);

        $payment->load('order');

        if (! $payment->isPending()) {
            return redirect()->route('storefront.checkout.confirmation', $payment->order);
        }

        return $this->themeView('pages.checkout-stripe', [
            'payment' => $payment,
            'order' => $payment->order,
            'publishableKey' => $payment->meta['publishable_key'] ?? null,
            'clientSecret' => $payment->meta['stripe_client_secret'] ?? null,
            'paymentIntentId' => $payment->transaction_reference,
            'seo' => [
                'title' => 'Pay with Stripe',
                'description' => 'Secure checkout for order '.$payment->order->number,
            ],
        ]);
    }

    /**
     * Browser callback after Stripe.js. Marks paid only after server-side
     * PaymentIntent retrieve — never because the browser reported success.
     */
    public function stripeVerify(Request $request, string $intent): RedirectResponse
    {
        $payment = $this->payments->findByIntentId($intent);
        if (! $payment || $payment->gateway !== StripePaymentGateway::IDENTIFIER) {
            abort(404);
        }

        $this->assertSessionOwnsPayment($request, $payment);

        $validated = $request->validate([
            'payment_intent_id' => ['required', 'string', 'max:128'],
        ]);

        try {
            $result = $this->processor->verify($payment, [
                'payment_intent_id' => $validated['payment_intent_id'],
                'server_confirm' => true,
            ]);
        } catch (PaymentProcessingException $exception) {
            return redirect()
                ->route('storefront.checkout.payment.stripe', $intent)
                ->withErrors(['payment' => $exception->getMessage()]);
        }

        $this->rememberOrder($request, $payment->order_id);
        $this->checkout->applyPaymentOutcome($payment->order->fresh() ?? $payment->order, $result->status);

        if ($result->status === PaymentStatus::Paid) {
            return redirect()
                ->route('storefront.checkout.confirmation', $payment->order_id)
                ->with('status', 'Payment verified with Stripe.');
        }

        if ($result->status === PaymentStatus::Failed || $result->status === PaymentStatus::Cancelled) {
            return redirect()
                ->route('storefront.checkout.payment.failed', $intent)
                ->with('status', $result->message ?? 'Payment failed.');
        }

        return redirect()
            ->route('storefront.checkout.confirmation', $payment->order_id)
            ->with('status', $result->message ?? 'Payment is still pending confirmation.');
    }

    /**
     * Server-side capture. Browser "success URL" alone must never mark paid.
     */
    public function confirm(Request $request, string $intent): RedirectResponse
    {
        $payment = $this->payments->findByIntentId($intent);
        if (! $payment || $payment->gateway !== SimulatedCardGateway::IDENTIFIER) {
            abort(404);
        }

        $this->assertSessionOwnsPayment($request, $payment);

        try {
            $intentResult = $this->payments->confirm($payment);
            $this->checkout->applyPaymentOutcome($payment->order, PaymentStatus::Paid);
            $this->rememberOrder($request, $payment->order_id);
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('storefront.checkout.payment.simulate', $intent)
                ->withErrors(['payment' => $exception->getMessage()]);
        }

        return redirect()
            ->route('storefront.checkout.confirmation', $intentResult->payment->order_id)
            ->with('status', 'Payment confirmed.');
    }

    public function cancel(Request $request, string $intent): RedirectResponse
    {
        $payment = $this->payments->findByIntentId($intent);
        if (! $payment) {
            abort(404);
        }

        $this->assertSessionOwnsPayment($request, $payment);

        try {
            $this->payments->cancel($payment, 'Customer cancelled on payment page');
            $this->checkout->applyPaymentOutcome($payment->order, PaymentStatus::Cancelled);
            $this->rememberOrder($request, $payment->order_id);
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('storefront.checkout.confirmation', $payment->order_id)
                ->withErrors(['payment' => $exception->getMessage()]);
        }

        return redirect()
            ->route('storefront.checkout.payment.cancelled', $intent)
            ->with('status', 'Payment was cancelled.');
    }

    public function fail(Request $request, string $intent): RedirectResponse
    {
        $payment = $this->payments->findByIntentId($intent);
        if (! $payment || $payment->gateway !== SimulatedCardGateway::IDENTIFIER) {
            abort(404);
        }

        $this->assertSessionOwnsPayment($request, $payment);

        try {
            $this->payments->fail($payment, 'Simulated payment decline');
            $this->checkout->applyPaymentOutcome($payment->order, PaymentStatus::Failed);
            $this->rememberOrder($request, $payment->order_id);
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('storefront.checkout.confirmation', $payment->order_id)
                ->withErrors(['payment' => $exception->getMessage()]);
        }

        return redirect()
            ->route('storefront.checkout.payment.failed', $intent)
            ->with('status', 'Payment failed.');
    }

    /**
     * Return URL after an external gateway — informational only. Does not capture payment.
     */
    public function returnSuccess(Request $request, string $intent): RedirectResponse
    {
        $payment = $this->payments->findByIntentId($intent);
        if (! $payment) {
            abort(404);
        }

        $this->assertSessionOwnsPayment($request, $payment);

        $this->rememberOrder($request, $payment->order_id);

        return redirect()
            ->route('storefront.checkout.confirmation', $payment->order_id)
            ->with('status', $payment->isPaid()
                ? 'Payment received.'
                : 'Order placed. Payment is still pending confirmation.');
    }

    public function cancelled(Request $request, string $intent): View
    {
        $payment = $this->payments->findByIntentId($intent);
        if (! $payment) {
            abort(404);
        }

        $this->assertSessionOwnsPayment($request, $payment);

        return $this->themeView('pages.checkout-payment-result', [
            'payment' => $payment->load('order'),
            'result' => 'cancelled',
            'seo' => ['title' => 'Payment cancelled'],
        ]);
    }

    public function failed(Request $request, string $intent): View
    {
        $payment = $this->payments->findByIntentId($intent);
        if (! $payment) {
            abort(404);
        }

        $this->assertSessionOwnsPayment($request, $payment);

        return $this->themeView('pages.checkout-payment-result', [
            'payment' => $payment->load('order'),
            'result' => 'failed',
            'seo' => ['title' => 'Payment failed'],
        ]);
    }

    private function assertSessionOwnsPayment(Request $request, Payment $payment): void
    {
        $intents = $request->session()->get(self::SESSION_PAYMENT_INTENTS_KEY, []);
        $orders = $request->session()->get('mgv.checkout.recent_orders', []);

        $ownsIntent = is_array($intents) && in_array((string) $payment->intent_id, array_map('strval', $intents), true);
        $ownsOrder = is_array($orders) && in_array((string) $payment->order_id, array_map('strval', $orders), true);

        if (! $ownsIntent && ! $ownsOrder) {
            abort(404);
        }
    }

    private function rememberOrder(Request $request, string $orderId): void
    {
        $orders = $request->session()->get('mgv.checkout.recent_orders', []);
        $orders = array_values(array_unique([...((array) $orders), $orderId]));
        $request->session()->put('mgv.checkout.recent_orders', array_slice($orders, -20));
    }
}
