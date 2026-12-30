<?php

namespace App\Modules\Checkout\Contracts;

use App\Modules\Cart\Data\CartSummary;
use App\Modules\Checkout\Data\CheckoutAddress;
use App\Modules\Checkout\Data\CheckoutTotals;
use App\Modules\Checkout\Data\PlaceOrderResult;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Shipping\Data\ShippingQuoteRequest;
use App\Modules\Tax\Data\TaxAddress;
use Illuminate\Http\Request;

interface CheckoutServiceContract
{
    /**
     * Build a live checkout quote from the current cart.
     *
     * @return array{
     *   summary: CartSummary,
     *   totals: CheckoutTotals,
     *   payment_methods: list<PaymentMethod>,
     *   placement_key: string
     * }
     */
    public function prepare(Request $request, ?TaxAddress $taxAddress = null, ?ShippingQuoteRequest $shippingRequest = null): array;

    /**
     * @param  array{
     *   email: string,
     *   phone?: string|null,
     *   customer_name: string,
     *   billing: CheckoutAddress,
     *   shipping?: CheckoutAddress|null,
     *   shipping_same_as_billing?: bool,
     *   shipping_method_id?: string|null,
     *   payment_method: PaymentMethod|string,
     *   placement_key: string,
     *   notes?: string|null,
     *   coupon_code?: string|null
     * }  $payload
     */
    public function place(Request $request, array $payload): PlaceOrderResult;
}
