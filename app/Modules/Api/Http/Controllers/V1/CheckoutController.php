<?php

namespace App\Modules\Api\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Modules\Api\Http\Requests\PlaceOrderApiRequest;
use App\Modules\Api\Http\Resources\OrderResource;
use App\Modules\Api\Support\ApiMoney;
use App\Modules\Api\Support\ApiResponse;
use App\Modules\Checkout\Contracts\CheckoutServiceContract;
use App\Modules\Checkout\Data\CheckoutAddress;
use App\Modules\Checkout\Data\CheckoutTotals;
use App\Modules\Checkout\Exceptions\CheckoutException;
use App\Modules\Payments\Data\PaymentIntent;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Shipping\Data\ShippingEstimate;
use App\Modules\Shipping\Data\ShippingQuoteRequest;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Tax\Data\TaxAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(private readonly CheckoutServiceContract $checkout) {}

    public function prepare(Request $request): JsonResponse
    {
        try {
            $country = strtoupper((string) $request->input('country', $this->defaultCountry()));
            $state = $request->filled('state') ? strtoupper((string) $request->input('state')) : null;
            $methodId = $request->filled('shipping_method_id') ? (string) $request->input('shipping_method_id') : null;

            $prepared = $this->checkout->prepare(
                $request,
                new TaxAddress($country, $state),
                new ShippingQuoteRequest(
                    subtotal: (string) $request->input('subtotal', '0'),
                    countryCode: $country,
                    stateCode: $state,
                    methodId: $methodId,
                ),
            );
        } catch (CheckoutException $exception) {
            return ApiResponse::error($exception->getMessage(), 422, code: 'checkout_error');
        }

        return ApiResponse::success([
            'summary' => $prepared['summary']->toArray(),
            'totals' => $this->totalsPayload($prepared['totals']),
            'payment_methods' => array_map(
                fn (PaymentMethod $method) => $method->value,
                $prepared['payment_methods'],
            ),
            'placement_key' => $prepared['placement_key'],
        ]);
    }

    public function place(PlaceOrderApiRequest $request): JsonResponse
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
            return ApiResponse::error($exception->getMessage(), 422, code: 'checkout_error');
        }

        $result->order->load('items');

        return ApiResponse::created([
            'order' => new OrderResource($result->order),
            'payment' => $this->paymentIntentPayload($result->payment),
            'was_duplicate' => $result->wasDuplicate,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function totalsPayload(CheckoutTotals $totals): array
    {
        return [
            'subtotal' => ApiMoney::format($totals->subtotal),
            'discount' => ApiMoney::format($totals->discount),
            'tax' => ApiMoney::format($totals->tax),
            'shipping' => ApiMoney::format($totals->shipping),
            'grand_total' => ApiMoney::format($totals->grandTotal),
            'tax_breakdown' => $totals->taxBreakdown->toSnapshot(),
            'shipping_estimate' => $this->shippingEstimatePayload($totals->shippingEstimate),
            'available_shipping_methods' => array_map(
                fn (ShippingEstimate $estimate) => $this->shippingEstimatePayload($estimate),
                $totals->availableShippingMethods,
            ),
            'coupon' => $totals->coupon,
            'coupon_error' => $totals->couponError,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function shippingEstimatePayload(ShippingEstimate $estimate): array
    {
        return [
            'amount' => ApiMoney::format($estimate->amount),
            'label' => $estimate->label,
            'available' => $estimate->available,
            'method_id' => $estimate->methodId,
            'method_code' => $estimate->methodCode,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentIntentPayload(PaymentIntent $intent): array
    {
        return [
            'payment_id' => $intent->payment->id,
            'intent_id' => $intent->payment->intent_id,
            'method' => $intent->method->value,
            'status' => $intent->status->value,
            'amount' => ApiMoney::format($intent->amount),
            'redirect_url' => $intent->redirectUrl,
        ];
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
