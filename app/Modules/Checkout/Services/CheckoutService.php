<?php

namespace App\Modules\Checkout\Services;

use App\Core\Support\Money;
use App\Core\Support\Quantity;
use App\Modules\Cart\Contracts\CartManagerContract;
use App\Modules\Cart\Data\CartSummary;
use App\Modules\Catalog\Contracts\StockAvailabilityContract;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\WeightUnitService;
use App\Modules\Checkout\Contracts\CheckoutServiceContract;
use App\Modules\Checkout\Contracts\CheckoutTotalsCalculatorContract;
use App\Modules\Checkout\Data\CheckoutAddress;
use App\Modules\Checkout\Data\CheckoutTotals;
use App\Modules\Checkout\Data\PlaceOrderResult;
use App\Modules\Checkout\Exceptions\CheckoutException;
use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Services\CustomerAccountPolicy;
use App\Modules\Inventory\Contracts\InventoryFulfillmentContract;
use App\Modules\Inventory\Exceptions\InventoryException;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Mail\OrderPlacedMail;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Services\OrderNumberGenerator;
use App\Modules\Orders\Services\OrderStatusService;
use App\Modules\Payments\Contracts\PaymentOrchestratorContract;
use App\Modules\Payments\Data\PaymentIntent;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Promotions\Contracts\CouponRedemptionContract;
use App\Modules\Promotions\Data\CouponApplicationContext;
use App\Modules\Shipping\Contracts\ShipmentManagementContract;
use App\Modules\Shipping\Data\ShippingQuoteRequest;
use App\Modules\Shipping\Enums\ShipmentStatus;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Providers\ManualShippingProvider;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Tax\Data\TaxAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CheckoutService implements CheckoutServiceContract
{
    public const SESSION_PLACEMENT_KEY = 'mgv.checkout.placement_key';

    public function __construct(
        private readonly CartManagerContract $carts,
        private readonly CheckoutTotalsCalculatorContract $totals,
        private readonly PaymentOrchestratorContract $payments,
        private readonly CouponRedemptionContract $coupons,
        private readonly StockAvailabilityContract $stock,
        private readonly InventoryFulfillmentContract $inventory,
        private readonly ShipmentManagementContract $shipmentManagement,
        private readonly OrderNumberGenerator $orderNumbers,
        private readonly OrderStatusService $orderStatuses,
        private readonly WeightUnitService $units,
    ) {}

    public function prepare(Request $request, ?TaxAddress $taxAddress = null, ?ShippingQuoteRequest $shippingRequest = null): array
    {
        $this->assertGuestCheckoutAllowed($request);

        $summary = $this->carts->summary($request);

        if ($summary->isEmpty()) {
            throw new CheckoutException('Your cart is empty.');
        }

        $this->assertMinimumOrder($summary->subtotal);

        $cart = $this->carts->resolve($request);
        $lines = $this->buildCalculatorLines($summary);
        $quote = $this->totals->calculate(
            lines: $lines,
            couponCode: $cart->coupon_code,
            customerId: $this->customerId(),
            taxAddress: $taxAddress,
            shippingRequest: $shippingRequest,
        );

        return [
            'summary' => $summary,
            'totals' => $quote,
            'payment_methods' => $this->payments->availableMethods([
                'amount' => $quote->grandTotal,
                'shipping_zone_id' => $quote->shippingEstimate->snapshot['zone_id'] ?? null,
            ]),
            'placement_key' => $this->placementKey($request),
        ];
    }

    public function place(Request $request, array $payload): PlaceOrderResult
    {
        $this->assertGuestCheckoutAllowed($request);

        $placementKey = (string) ($payload['placement_key'] ?? '');
        if ($placementKey === '') {
            throw new CheckoutException('Missing checkout placement key.');
        }

        $lock = Cache::lock('checkout:place:'.$placementKey, 15);

        if (! $lock->get()) {
            throw new CheckoutException('Another checkout request is already in progress. Please wait.');
        }

        try {
            $existing = Order::query()->where('placement_key', $placementKey)->first();
            if ($existing) {
                return $this->duplicateResult($existing);
            }

            return $this->placeLocked($request, $payload, $placementKey);
        } finally {
            $lock->release();
        }
    }

    private function duplicateResult(Order $order): PlaceOrderResult
    {
        $payment = $order->latestPayment()->first();

        if (! $payment) {
            throw new CheckoutException('Duplicate order is missing a payment record.');
        }

        return new PlaceOrderResult(
            order: $order->load(['items', 'payments']),
            payment: new PaymentIntent(
                payment: $payment,
                method: $payment->method,
                status: $payment->status,
                amount: (string) $payment->amount,
                redirectUrl: $payment->isPending()
                    ? ($payment->meta['redirect_url']
                        ?? match ($payment->method) {
                            PaymentMethod::Card => route('storefront.checkout.payment.simulate', $payment->intent_id),
                            PaymentMethod::Razorpay => route('storefront.checkout.payment.razorpay', $payment->intent_id),
                            PaymentMethod::Stripe => route('storefront.checkout.payment.stripe', $payment->intent_id),
                            default => null,
                        })
                    : null,
                meta: $payment->meta ?? [],
            ),
            wasDuplicate: true,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function placeLocked(Request $request, array $payload, string $placementKey): PlaceOrderResult
    {
        $summary = $this->carts->summary($request);
        if ($summary->isEmpty()) {
            throw new CheckoutException('Your cart is empty.');
        }

        foreach ($summary->lines as $line) {
            if (! $line->isPurchasable) {
                throw new CheckoutException(sprintf('"%s" is no longer available.', $line->productName));
            }
        }

        $this->assertMinimumOrder($summary->subtotal);

        $billing = $payload['billing'] instanceof CheckoutAddress
            ? $payload['billing']
            : CheckoutAddress::fromArray($payload['billing']);

        $sameAsBilling = (bool) ($payload['shipping_same_as_billing'] ?? true);
        $shipping = $sameAsBilling
            ? $billing
            : ($payload['shipping'] instanceof CheckoutAddress
                ? $payload['shipping']
                : CheckoutAddress::fromArray($payload['shipping'] ?? []));

        $paymentMethod = $payload['payment_method'] instanceof PaymentMethod
            ? $payload['payment_method']
            : PaymentMethod::from((string) $payload['payment_method']);

        $taxAddress = new TaxAddress($shipping->countryCode, $shipping->state);
        $shippingRequest = new ShippingQuoteRequest(
            subtotal: Money::zero(),
            countryCode: $shipping->countryCode,
            stateCode: $shipping->state,
            methodId: $payload['shipping_method_id'] ?? null,
        );

        $cart = $this->carts->resolve($request);
        $couponCode = $payload['coupon_code'] ?? $cart->coupon_code;

        $lines = $this->buildCalculatorLines($summary);
        $totals = $this->totals->calculate(
            lines: $lines,
            couponCode: $couponCode,
            customerId: $this->customerId(),
            taxAddress: $taxAddress,
            shippingRequest: $shippingRequest,
        );

        if ($totals->couponError) {
            throw new CheckoutException($totals->couponError);
        }

        if ($payload['shipping_method_id'] ?? null) {
            $matched = collect($totals->availableShippingMethods)
                ->first(fn ($method) => $method->methodId === $payload['shipping_method_id']);
            if (! $matched) {
                throw new CheckoutException('Selected shipping method is not available for this address.');
            }
        }

        $customer = Auth::guard('customer')->user();
        $email = strtolower(trim((string) $payload['email']));
        $customerName = trim((string) $payload['customer_name']);
        $phone = filled($payload['phone'] ?? null) ? trim((string) $payload['phone']) : null;

        $order = DB::transaction(function () use (

            $summary,
            $totals,
            $billing,
            $shipping,
            $sameAsBilling,
            $paymentMethod,
            $placementKey,
            $customer,
            $email,
            $customerName,
            $phone,
            $cart,
            $couponCode,
            $payload,
        ) {
            $this->assertStockForSummary($summary);

            $orderStatus = $paymentMethod->requiresOnlineCapture()
                ? OrderStatus::Pending
                : OrderStatus::Processing;

            $snapshot = $totals->toOrderSnapshot();

            $order = Order::query()->create([
                'number' => $this->orderNumbers->next(),
                'placement_key' => $placementKey,
                'customer_id' => $customer?->id,
                'email' => $email,
                'phone' => $phone,
                'customer_name' => $customerName,
                'customer_snapshot' => [
                    'name' => $customerName,
                    'email' => $email,
                    'phone' => $phone,
                    'customer_id' => $customer?->id,
                    'captured_at' => now()->toIso8601String(),
                ],
                'billing_address' => $billing->toArray(),
                'shipping_address' => $shipping->toArray(),
                'shipping_same_as_billing' => $sameAsBilling,
                'status' => $orderStatus,
                'currency' => $summary->currency,
                'subtotal' => $snapshot['subtotal'],
                'discount_total' => $snapshot['discount_total'],
                'coupon_code' => $totals->coupon['code'] ?? $couponCode,
                'coupon_snapshot' => $totals->coupon ? [
                    'code' => $totals->coupon['code'] ?? $couponCode,
                    'label' => $totals->coupon['label'] ?? null,
                    'amount' => $totals->coupon['amount'] ?? $snapshot['discount_total'],
                    'frozen' => true,
                    'captured_at' => now()->toIso8601String(),
                ] : null,
                'tax_total' => $snapshot['tax_total'],
                'shipping_total' => $snapshot['shipping_total'],
                'grand_total' => $snapshot['grand_total'],
                'prices_include_tax' => $snapshot['prices_include_tax'],
                'tax_breakdown' => $snapshot['tax_breakdown'],
                'shipping_method_id' => $snapshot['shipping_method_id'],
                'shipping_method_code' => $snapshot['shipping_method_code'],
                'shipping_method_name' => $snapshot['shipping_method_name'],
                'shipping_snapshot' => $snapshot['shipping_snapshot'],
                'shipping_country_code' => $shipping->countryCode,
                'shipping_state_code' => $shipping->state,
                'payment_method' => $paymentMethod,
                'payment_status' => PaymentStatus::Pending,
                'cart_id' => $cart->id,
                'notes' => filled($payload['notes'] ?? null) ? trim((string) $payload['notes']) : null,
                'placed_at' => now(),
            ]);

            $this->createLineItems($order, $summary, $totals);
            $this->createShipment($order, $totals);
            $this->orderStatuses->recordInitial($order, 'customer', $customer?->id);

            try {
                $this->inventory->handleOrderPlaced($order->id, $this->inventoryLines($summary));
            } catch (InventoryException $exception) {
                throw new CheckoutException($exception->getMessage(), 0, $exception);
            }

            if ($totals->coupon && filled($totals->coupon['code'] ?? null)) {
                $usage = $this->coupons->redeem(
                    code: (string) $totals->coupon['code'],
                    subtotal: $summary->subtotal,
                    context: $this->couponContext($summary),
                    orderId: $order->id,
                    cartId: $cart->id,
                );
                $order->forceFill(['coupon_usage_id' => $usage->id])->save();
            }

            return $order->fresh(['items']) ?? $order;
        });

        $intent = $this->payments->createIntent($order, $paymentMethod);

        $order->forceFill([
            'payment_status' => $intent->status,
        ])->save();

        // Clear cart after successful placement (payment may still be pending).
        $this->carts->clear($request);
        $request->session()->forget(self::SESSION_PLACEMENT_KEY);

        if (filled($order->email)) {
            Mail::to($order->email)->queue((new OrderPlacedMail($order->fresh(['items']) ?? $order))->afterCommit());
        }

        return new PlaceOrderResult(
            order: $order->load(['items', 'payments']),
            payment: $intent,
            wasDuplicate: false,
        );
    }

    public function applyPaymentOutcome(Order $order, PaymentStatus $status): Order
    {
        return DB::transaction(function () use ($order, $status) {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $locked->forceFill([
                'payment_status' => $status,
            ]);

            if ($status === PaymentStatus::Paid || $status === PaymentStatus::Authorized) {
                if ($locked->status === OrderStatus::Pending) {
                    $locked->status = OrderStatus::Processing;
                }

                if ($status === PaymentStatus::Paid) {
                    $this->inventory->handlePaymentCaptured($locked->id);
                }
            } elseif ($status === PaymentStatus::Cancelled) {
                $locked->status = OrderStatus::Cancelled;
                $locked->cancelled_at = $locked->cancelled_at ?? now();
            } elseif ($status === PaymentStatus::Failed) {
                // Keep order pending so staff can retry or cancel; payment_status carries the failure.
                $locked->status = OrderStatus::Pending;
            } elseif ($status === PaymentStatus::Refunded) {
                $locked->status = OrderStatus::Refunded;
                $locked->refunded_at = $locked->refunded_at ?? now();
            }

            $locked->save();

            return $locked->fresh(['items', 'payments']) ?? $locked;
        });
    }

    private function placementKey(Request $request): string
    {
        $existing = $request->session()->get(self::SESSION_PLACEMENT_KEY);
        if (is_string($existing) && strlen($existing) >= 32) {
            return $existing;
        }

        $key = (string) Str::ulid();
        $request->session()->put(self::SESSION_PLACEMENT_KEY, $key);

        return $key;
    }

    /**
     * @return list<array{unit_price: string, quantity: string, product_id?: string, category_ids?: list<string>, tax_class?: string|null, weight?: string}>
     */
    private function buildCalculatorLines(CartSummary $summary): array
    {
        $lines = [];

        foreach ($summary->lines as $line) {
            $variant = ProductVariant::query()->with('product.categories')->find($line->variantId);
            $categoryIds = $variant?->product?->categories
                ?->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all() ?? [];

            $lines[] = [
                'unit_price' => $line->unitPrice,
                'quantity' => $line->quantity,
                'product_id' => $line->productId,
                'category_ids' => $categoryIds,
                'tax_class' => $variant?->product?->tax_class ?: 'standard',
                'weight' => $this->shippingWeight($variant, (string) $line->quantity),
            ];
        }

        return $lines;
    }

    private function shippingWeight(?ProductVariant $variant, string $quantity): string
    {
        if ($variant?->soldByWeight()) {
            $factor = $this->units->kgFactor($variant->product?->weight_unit ?: 'kg') ?? '1';

            return Quantity::multiply($quantity, $factor);
        }

        return Money::multiply((string) ($variant?->weight ?: '0'), $quantity);
    }

    private function createLineItems(Order $order, CartSummary $summary, CheckoutTotals $totals): void
    {
        $taxByClass = [];
        foreach ($totals->taxBreakdown->lines as $taxLine) {
            $taxByClass[strtolower($taxLine->taxClassCode)] = $taxLine;
        }

        foreach ($summary->lines as $line) {
            $variant = ProductVariant::query()->with('product')->find($line->variantId);
            $taxClass = strtolower((string) ($variant?->product?->tax_class ?: 'standard'));
            $taxLine = $taxByClass[$taxClass] ?? null;

            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $line->productId,
                'product_variant_id' => $line->variantId,
                'name' => $line->productName,
                'variant_name' => $line->variantName,
                'sku' => $line->sku,
                'quantity' => $line->quantity,
                'unit_price' => $line->unitPrice,
                'line_total' => $line->lineTotal,
                'tax_class' => $taxClass,
                'tax_rate' => $taxLine?->rate,
                // Order-level tax_breakdown is authoritative; line stores the rate class snapshot only.
                'tax_amount' => Money::zero(),
                'tax_snapshot' => $taxLine?->toArray(),
                'product_snapshot' => [
                    'product_id' => $line->productId,
                    'product_variant_id' => $line->variantId,
                    'product_name' => $line->productName,
                    'variant_name' => $line->variantName,
                    'sku' => $line->sku,
                    'unit_price' => $line->unitPrice,
                    'quantity' => $line->quantity,
                    'unit' => $variant?->quantityUnit(),
                    'line_total' => $line->lineTotal,
                    'tax_class' => $taxClass,
                    'snapshotted_at' => now()->toIso8601String(),
                ],
            ]);
        }
    }

    private function createShipment(Order $order, CheckoutTotals $totals): void
    {
        $shipment = Shipment::query()->create([
            'order_id' => $order->id,
            'sequence' => 1,
            'shipping_method_id' => $totals->shippingEstimate->methodId,
            'method_name' => $totals->shippingEstimate->label,
            'provider_key' => ManualShippingProvider::KEY,
            'provider_name' => 'Manual',
            'amount' => $totals->shippingEstimate->amount,
            'status' => ShipmentStatus::Pending,
            'meta' => $totals->shippingEstimate->toSnapshot(),
        ]);

        // Placeholder shipment at checkout represents the shipping charge line.
        // Fulfillment line items are attached when admin creates/processes packages.
        $this->shipmentManagement->ensureInitialShipmentDefaults($shipment);
    }

    private function assertStockForSummary(CartSummary $summary): void
    {
        foreach ($summary->lines as $line) {
            $variant = ProductVariant::query()->with('product')->find($line->variantId);
            if (! $variant || ! $variant->is_active || ! $variant->product || $variant->product->trashed()) {
                throw new CheckoutException(sprintf('"%s" is no longer available.', $line->productName));
            }

            if ($variant->product->status !== ProductStatus::Published) {
                throw new CheckoutException(sprintf('"%s" is no longer available.', $line->productName));
            }

            $stock = $this->stock->forVariant($variant);
            if (! ($stock['available'] ?? false)) {
                throw new CheckoutException(sprintf('"%s" is out of stock.', $line->productName));
            }

            if ($stock['quantity'] !== null && Quantity::isLessThan($stock['quantity'], $line->quantity)) {
                throw new CheckoutException(sprintf('Insufficient stock for "%s".', $line->productName));
            }
        }
    }

    /**
     * @return list<array{variant_id: string, quantity: string, name?: string}>
     */
    private function inventoryLines(CartSummary $summary): array
    {
        $lines = [];
        foreach ($summary->lines as $line) {
            $lines[] = [
                'variant_id' => $line->variantId,
                'quantity' => $line->quantity,
                'name' => $line->productName,
            ];
        }

        return $lines;
    }

    private function couponContext(CartSummary $summary): CouponApplicationContext
    {
        $lines = [];
        foreach ($summary->lines as $line) {
            $variant = ProductVariant::query()->with('product.categories')->find($line->variantId);
            $lines[] = [
                'product_id' => $line->productId,
                'category_ids' => $variant?->product?->categories
                    ?->pluck('id')
                    ->map(fn ($id) => (string) $id)
                    ->all() ?? [],
                'line_total' => $line->lineTotal,
            ];
        }

        return new CouponApplicationContext(
            lines: $lines,
            customerId: $this->customerId(),
        );
    }

    private function assertGuestCheckoutAllowed(Request $request): void
    {
        if (Auth::guard('customer')->check()) {
            return;
        }

        if (! $this->guestCheckoutEnabled()) {
            throw new CheckoutException('Please sign in to continue checkout.');
        }
    }

    private function assertMinimumOrder(string $subtotal): void
    {
        $minimum = Money::of((string) ($this->orderSettings()['minimum_order_amount'] ?? 0));
        if (Money::isLessThan($subtotal, $minimum)) {
            throw new CheckoutException('Your order does not meet the minimum order amount.');
        }
    }

    /**
     * Guests can always check out while customer login is off, since nobody could sign in.
     */
    private function guestCheckoutEnabled(): bool
    {
        return (bool) ($this->orderSettings()['guest_checkout'] ?? true)
            || ! app(CustomerAccountPolicy::class)->loginEnabled();
    }

    private function autoConfirm(): bool
    {
        return (bool) ($this->orderSettings()['auto_confirm_orders'] ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    private function orderSettings(): array
    {
        try {
            return app(StoreSettingsContract::class)->current()->orders;
        } catch (\Throwable) {
            return [
                'guest_checkout' => true,
                'minimum_order_amount' => 0,
                'auto_confirm_orders' => false,
            ];
        }
    }

    private function customerId(): ?string
    {
        $customer = Auth::guard('customer')->user();

        return $customer instanceof Customer ? (string) $customer->id : null;
    }
}
