<?php

namespace App\Modules\Checkout\Http\Controllers\Storefront;

use App\Core\Themes\Concerns\RendersTheme;
use App\Http\Controllers\Controller;
use App\Modules\Cart\Contracts\CartManagerContract;
use App\Modules\Checkout\Contracts\CheckoutServiceContract;
use App\Modules\Checkout\Data\CheckoutAddress;
use App\Modules\Checkout\Exceptions\CheckoutException;
use App\Modules\Checkout\Http\Requests\PlaceOrderRequest;
use App\Modules\Customers\Models\Customer;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Shipping\Data\ShippingQuoteRequest;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Tax\Data\TaxAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    use RendersTheme;

    public function __construct(
        private readonly CheckoutServiceContract $checkout,
        private readonly CartManagerContract $carts,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $summary = $this->carts->summary($request);

        if ($summary->isEmpty()) {
            return $this->themeView('pages.checkout', [
                'summary' => $summary,
                'totals' => null,
                'paymentMethods' => [],
                'placementKey' => null,
                'customer' => Auth::guard('customer')->user(),
                'steps' => ['information', 'shipping', 'payment', 'review'],
                'selectedCountry' => $this->defaultCountry(),
                'selectedState' => null,
                'selectedShippingMethodId' => null,
                'seo' => [
                    'title' => 'Checkout',
                    'description' => 'Complete your purchase.',
                    'canonical' => route('storefront.checkout'),
                ],
            ]);
        }

        try {
            $country = strtoupper((string) $request->input('country', $this->defaultCountry()));
            $state = $request->filled('state') ? strtoupper((string) $request->input('state')) : null;
            $methodId = $request->filled('shipping_method_id') ? (string) $request->input('shipping_method_id') : null;

            $prepared = $this->checkout->prepare(
                $request,
                new TaxAddress($country, $state),
                new ShippingQuoteRequest(
                    subtotal: '0',
                    countryCode: $country,
                    stateCode: $state,
                    methodId: $methodId,
                ),
            );
        } catch (CheckoutException $exception) {
            if (str_contains(strtolower($exception->getMessage()), 'sign in')) {
                return redirect()
                    ->guest(route('customer.login'))
                    ->with('status', $exception->getMessage());
            }

            return redirect()
                ->route('storefront.cart')
                ->withErrors(['checkout' => $exception->getMessage()]);
        }

        /** @var Customer|null $customer */
        $customer = Auth::guard('customer')->user();

        return $this->themeView('pages.checkout', [
            'summary' => $prepared['summary'],
            'totals' => $prepared['totals'],
            'paymentMethods' => $prepared['payment_methods'],
            'placementKey' => $prepared['placement_key'],
            'customer' => $customer,
            'steps' => ['information', 'shipping', 'payment', 'review'],
            'selectedCountry' => $country,
            'selectedState' => $state,
            'selectedShippingMethodId' => $methodId ?? $prepared['totals']->shippingEstimate->methodId,
            'seo' => [
                'title' => 'Checkout',
                'description' => 'Complete your purchase.',
                'canonical' => route('storefront.checkout'),
            ],
        ]);
    }

    public function store(PlaceOrderRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $result = $this->checkout->place($request, [
                'placement_key' => $validated['placement_key'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'customer_name' => $validated['customer_name'],
                'billing' => CheckoutAddress::fromArray($validated['billing']),
                'shipping' => isset($validated['shipping'])
                    ? CheckoutAddress::fromArray($validated['shipping'])
                    : null,
                'shipping_same_as_billing' => $request->boolean('shipping_same_as_billing', true),
                'shipping_method_id' => $validated['shipping_method_id'] ?? null,
                'payment_method' => PaymentMethod::from($validated['payment_method']),
                'notes' => $validated['notes'] ?? null,
                'coupon_code' => $validated['coupon_code'] ?? null,
            ]);
        } catch (CheckoutException $exception) {
            return back()
                ->withInput()
                ->withErrors(['checkout' => $exception->getMessage()]);
        }

        $recent = $request->session()->get('mgv.checkout.recent_orders', []);
        $recent = array_values(array_unique([...((array) $recent), $result->order->id]));
        $request->session()->put('mgv.checkout.recent_orders', array_slice($recent, -20));

        $intentId = $result->payment->payment->intent_id ?? null;
        if (is_string($intentId) && $intentId !== '') {
            $intents = $request->session()->get(PaymentController::SESSION_PAYMENT_INTENTS_KEY, []);
            $intents = array_values(array_unique([...((array) $intents), $intentId]));
            $request->session()->put(PaymentController::SESSION_PAYMENT_INTENTS_KEY, array_slice($intents, -20));
        }

        return redirect()->to($result->redirectUrl());
    }

    public function confirmation(Request $request, Order $order): View|RedirectResponse
    {
        if (! $this->canViewOrder($request, $order)) {
            abort(404);
        }

        $order->load(['items', 'payments', 'shipments']);

        return $this->themeView('pages.checkout-confirmation', [
            'order' => $order,
            'seo' => [
                'title' => 'Order '.$order->number,
                'description' => 'Order confirmation',
                'canonical' => route('storefront.checkout.confirmation', $order),
            ],
        ]);
    }

    private function canViewOrder(Request $request, Order $order): bool
    {
        $customer = Auth::guard('customer')->user();
        if ($customer && (int) $order->customer_id === (int) $customer->id) {
            return true;
        }

        $allowed = $request->session()->get('mgv.checkout.recent_orders', []);

        return is_array($allowed) && in_array($order->id, $allowed, true);
    }

    private function defaultCountry(): string
    {
        try {
            return strtoupper(app(StoreSettingsContract::class)->current()->country);
        } catch (\Throwable) {
            return strtoupper((string) config('mgv.store.country', 'US'));
        }
    }
}
