<?php

namespace Tests\Feature\Checkout;

use App\Core\Support\Money;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Models\Product;
use App\Modules\Customers\Models\Customer;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryLocation;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use App\Modules\Promotions\Models\Coupon;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Tax\Models\TaxClass;
use App\Modules\Tax\Models\TaxRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_place_cod_order_and_cart_is_cleared(): void
    {
        config(['mgv.shipping.flat_rate' => '5.0000', 'mgv.shipping.free_from' => '9999']);

        app(StoreSettingsContract::class)->update([
            'tax_settings' => [
                'tax_enabled' => true,
                'prices_include_tax' => false,
                'default_tax_rate' => 10,
                'tax_label' => 'Tax',
            ],
            'order_settings' => [
                'guest_checkout' => true,
                'minimum_order_amount' => 0,
                'order_number_prefix' => 'MGV-',
                'auto_confirm_orders' => false,
                'allow_reorder' => true,
                'allow_cod' => true,
                'allow_card' => true,
            ],
        ]);

        $product = Product::factory()->published()->create(['name' => 'Trail Bottle', 'tax_class' => 'standard']);
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['regular_price' => Money::of('40.0000'), 'sale_price' => null])->save();

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertRedirect(route('storefront.cart'));

        $checkout = $this->get(route('storefront.checkout'))->assertOk();
        $checkout->assertSee('Trail Bottle')->assertSee('Place order');

        $placementKey = session('mgv.checkout.placement_key');
        $this->assertNotEmpty($placementKey);

        $this->post(route('storefront.checkout.store'), $this->validCheckoutPayload([
            'placement_key' => $placementKey,
            'payment_method' => PaymentMethod::Cod->value,
        ]))->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame(OrderStatus::Processing, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertSame(PaymentMethod::Cod, $order->payment_method);
        $this->assertSame('guest@example.com', $order->email);
        $this->assertNotNull($order->billing_address);
        $this->assertNotNull($order->shipping_address);
        $this->assertNotNull($order->tax_breakdown);
        $this->assertNotNull($order->shipping_snapshot);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('shipments', 1);
        $this->assertDatabaseCount('cart_items', 0);

        $item = $order->items()->firstOrFail();
        $this->assertSame('Trail Bottle', $item->name);
        $this->assertTrue(Money::equals((string) $item->unit_price, '40.0000'));
        $this->assertNotNull($item->product_snapshot);

        $this->get(route('storefront.checkout.confirmation', $order))
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee('Trail Bottle');
    }

    public function test_registered_customer_checkout_attaches_customer_id(): void
    {
        config(['mgv.shipping.flat_rate' => '5.0000', 'mgv.shipping.free_from' => '9999']);

        $customer = Customer::factory()->create([
            'name' => 'Amit Shopper',
            'email' => 'amit@example.com',
            'phone' => '555-0100',
        ]);

        $product = Product::factory()->published()->create();
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['regular_price' => Money::of('25.0000'), 'sale_price' => null])->save();

        $this->actingAs($customer, 'customer')
            ->post(route('storefront.cart.items.store'), [
                'variant_id' => $variant->id,
                'quantity' => 2,
            ])->assertRedirect();

        $this->actingAs($customer, 'customer')
            ->get(route('storefront.checkout'))
            ->assertOk()
            ->assertSee('amit@example.com');

        $placementKey = session('mgv.checkout.placement_key');

        $this->actingAs($customer, 'customer')
            ->post(route('storefront.checkout.store'), $this->validCheckoutPayload([
                'placement_key' => $placementKey,
                'email' => 'amit@example.com',
                'customer_name' => 'Amit Shopper',
                'phone' => '555-0100',
            ]))->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame((int) $customer->id, (int) $order->customer_id);
        $this->assertSame('amit@example.com', $order->email);
    }

    public function test_guest_checkout_can_be_disabled(): void
    {
        app(StoreSettingsContract::class)->update([
            'order_settings' => array_merge(
                app(StoreSettingsContract::class)->current()->orders,
                ['guest_checkout' => false]
            ),
        ]);

        $product = Product::factory()->published()->create();
        $variant = $product->variants()->firstOrFail();

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $this->get(route('storefront.checkout'))
            ->assertRedirect(route('customer.login'));
    }

    public function test_server_recalculates_prices_and_rejects_unavailable_products(): void
    {
        config(['mgv.shipping.flat_rate' => '5.0000', 'mgv.shipping.free_from' => '9999']);

        $product = Product::factory()->published()->create(['name' => 'Draft Bound']);
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['regular_price' => Money::of('15.0000'), 'sale_price' => null])->save();

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        // Client cannot force a cheaper unit price through cart.
        CartItem::query()->firstOrFail()->forceFill(['unit_price' => Money::of('1.0000')])->save();

        $this->get(route('storefront.checkout'))->assertOk();
        $placementKey = session('mgv.checkout.placement_key');

        $product->forceFill(['status' => ProductStatus::Draft])->save();

        $this->from(route('storefront.checkout'))
            ->post(route('storefront.checkout.store'), $this->validCheckoutPayload([
                'placement_key' => $placementKey,
            ]))
            ->assertRedirect(route('storefront.checkout'))
            ->assertSessionHasErrors('checkout');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_duplicate_placement_key_does_not_create_second_order(): void
    {
        config(['mgv.shipping.flat_rate' => '5.0000', 'mgv.shipping.free_from' => '9999']);

        $product = Product::factory()->published()->create();
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['regular_price' => Money::of('30.0000'), 'sale_price' => null])->save();

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $this->get(route('storefront.checkout'));
        $placementKey = session('mgv.checkout.placement_key');
        $payload = $this->validCheckoutPayload(['placement_key' => $placementKey]);

        $this->post(route('storefront.checkout.store'), $payload)->assertRedirect();
        $this->assertDatabaseCount('orders', 1);

        // Cart is empty; duplicate key still resolves the original order without creating another.
        $firstOrderId = Order::query()->value('id');

        // Restore a cart line and reuse the same placement key via direct service path simulation:
        // posting again with the same key after cart clear should still hit duplicate handling
        // only if an order already exists for that key — which it does.
        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        session(['mgv.checkout.placement_key' => $placementKey]);

        $this->post(route('storefront.checkout.store'), $payload)->assertRedirect();
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame($firstOrderId, Order::query()->value('id'));
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_card_return_url_does_not_mark_order_paid_but_confirm_does(): void
    {
        config(['mgv.shipping.flat_rate' => '5.0000', 'mgv.shipping.free_from' => '9999']);

        $product = Product::factory()->published()->create();
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['regular_price' => Money::of('50.0000'), 'sale_price' => null])->save();

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        $this->get(route('storefront.checkout'));
        $placementKey = session('mgv.checkout.placement_key');

        $response = $this->post(route('storefront.checkout.store'), $this->validCheckoutPayload([
            'placement_key' => $placementKey,
            'payment_method' => PaymentMethod::Card->value,
        ]));

        $order = Order::query()->firstOrFail();
        $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $response->assertRedirect(route('storefront.checkout.payment.simulate', $payment->intent_id));

        $this->get(route('storefront.checkout.payment.return', $payment->intent_id))
            ->assertRedirect(route('storefront.checkout.confirmation', $order));

        $order->refresh();
        $payment->refresh();
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->status);

        $this->post(route('storefront.checkout.payment.confirm', $payment->intent_id))
            ->assertRedirect(route('storefront.checkout.confirmation', $order));

        $order->refresh();
        $payment->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(OrderStatus::Processing, $order->status);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_payment_cancellation_and_failure_update_order_status(): void
    {
        config(['mgv.shipping.flat_rate' => '5.0000', 'mgv.shipping.free_from' => '9999']);

        $makePendingCardOrder = function (): Payment {
            $product = Product::factory()->published()->create();
            $variant = $product->variants()->firstOrFail();
            $variant->forceFill(['regular_price' => Money::of('20.0000'), 'sale_price' => null])->save();

            $this->post(route('storefront.cart.items.store'), [
                'variant_id' => $variant->id,
                'quantity' => 1,
            ]);
            $this->get(route('storefront.checkout'));
            $key = session('mgv.checkout.placement_key');

            $this->post(route('storefront.checkout.store'), $this->validCheckoutPayload([
                'placement_key' => $key,
                'payment_method' => PaymentMethod::Card->value,
                'email' => 'pay-'.uniqid().'@example.com',
            ]));

            return Payment::query()->latest('id')->firstOrFail();
        };

        $cancelPayment = $makePendingCardOrder();
        $this->post(route('storefront.checkout.payment.cancel', $cancelPayment->intent_id))
            ->assertRedirect(route('storefront.checkout.payment.cancelled', $cancelPayment->intent_id));
        $this->assertSame(PaymentStatus::Cancelled, $cancelPayment->fresh()->status);
        $this->assertSame(OrderStatus::Cancelled, $cancelPayment->order->fresh()->status);

        $failPayment = $makePendingCardOrder();
        $this->post(route('storefront.checkout.payment.fail', $failPayment->intent_id))
            ->assertRedirect(route('storefront.checkout.payment.failed', $failPayment->intent_id));
        $this->assertSame(PaymentStatus::Failed, $failPayment->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $failPayment->order->fresh()->status);
    }

    public function test_checkout_applies_coupon_and_snapshots_tax_shipping(): void
    {
        config(['mgv.shipping.flat_rate' => '5.0000', 'mgv.shipping.free_from' => '9999']);

        app(StoreSettingsContract::class)->update([
            'tax_settings' => [
                'tax_enabled' => true,
                'prices_include_tax' => false,
                'default_tax_rate' => 0,
                'tax_label' => 'Tax',
            ],
        ]);

        $standard = TaxClass::query()->where('code', 'standard')->firstOrFail();
        TaxRate::factory()->create([
            'tax_class_id' => $standard->id,
            'country_code' => 'US',
            'rate' => Money::of('10'),
            'name' => 'US 10%',
        ]);

        Coupon::factory()->fixed('5.0000')->create(['code' => 'SAVE5']);

        $product = Product::factory()->published()->create(['tax_class' => 'standard']);
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['regular_price' => Money::of('40.0000'), 'sale_price' => null])->save();

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        $this->post(route('storefront.cart.coupon.apply'), ['code' => 'SAVE5']);

        $this->get(route('storefront.checkout'))->assertOk()->assertSee('SAVE5');
        $placementKey = session('mgv.checkout.placement_key');

        $this->post(route('storefront.checkout.store'), $this->validCheckoutPayload([
            'placement_key' => $placementKey,
            'coupon_code' => 'SAVE5',
        ]))->assertRedirect();

        $order = Order::query()->firstOrFail();
        // 40 - 5 = 35 taxable, tax 3.5, shipping 5 => 43.5
        $this->assertTrue(Money::equals((string) $order->subtotal, '40.0000'));
        $this->assertTrue(Money::equals((string) $order->discount_total, '5.0000'));
        $this->assertTrue(Money::equals((string) $order->tax_total, '3.5000'));
        $this->assertTrue(Money::equals((string) $order->shipping_total, '5.0000'));
        $this->assertTrue(Money::equals((string) $order->grand_total, '43.5000'));
        $this->assertSame('SAVE5', $order->coupon_code);
        $this->assertNotNull($order->coupon_usage_id);
        $this->assertSame('US 10%', $order->tax_breakdown['lines'][0]['label']);
    }

    public function test_checkout_validates_required_customer_and_address_fields(): void
    {
        $product = Product::factory()->published()->create();
        $variant = $product->variants()->firstOrFail();

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        $this->get(route('storefront.checkout'));

        $this->from(route('storefront.checkout'))
            ->post(route('storefront.checkout.store'), [
                'placement_key' => session('mgv.checkout.placement_key'),
                'payment_method' => 'cod',
            ])
            ->assertSessionHasErrors(['email', 'customer_name', 'billing.name', 'billing.line1', 'billing.city', 'billing.postal_code', 'billing.country_code']);
    }

    public function test_checkout_decrements_inventory_when_tracked(): void
    {
        config(['mgv.shipping.flat_rate' => '5.0000', 'mgv.shipping.free_from' => '9999']);

        app(StoreSettingsContract::class)->update([
            'inventory_settings' => array_merge(
                app(StoreSettingsContract::class)->current()->inventory,
                [
                    'track_inventory' => true,
                    'allow_backorders' => false,
                    'stock_reduction_policy' => 'on_place',
                ]
            ),
        ]);

        $product = Product::factory()->published()->create();
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['regular_price' => Money::of('12.0000'), 'sale_price' => null])->save();

        $location = InventoryLocation::factory()->default()->create();
        InventoryItem::factory()->forVariant($variant)->create([
            'inventory_location_id' => $location->id,
            'on_hand' => 3,
            'reserved' => 0,
        ]);

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);
        $this->get(route('storefront.checkout'));

        $this->post(route('storefront.checkout.store'), $this->validCheckoutPayload([
            'placement_key' => session('mgv.checkout.placement_key'),
        ]))->assertRedirect();

        $item = InventoryItem::query()->where('product_variant_id', $variant->id)->firstOrFail();
        $this->assertSame('1.000', $item->on_hand);
        $this->assertSame('0.000', $item->reserved);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('inventory_movements', 1);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validCheckoutPayload(array $overrides = []): array
    {
        return array_merge([
            'placement_key' => (string) str()->ulid(),
            'email' => 'guest@example.com',
            'phone' => '555-1111',
            'customer_name' => 'Guest Buyer',
            'payment_method' => PaymentMethod::Cod->value,
            'shipping_same_as_billing' => '1',
            'billing' => [
                'name' => 'Guest Buyer',
                'line1' => '100 Market St',
                'line2' => '',
                'city' => 'Austin',
                'state' => 'TX',
                'postal_code' => '78701',
                'country_code' => 'US',
            ],
            'shipping' => [
                'name' => 'Guest Buyer',
                'line1' => '100 Market St',
                'city' => 'Austin',
                'state' => 'TX',
                'postal_code' => '78701',
                'country_code' => 'US',
            ],
        ], $overrides);
    }
}
