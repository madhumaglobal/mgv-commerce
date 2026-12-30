<?php

namespace Tests\Feature\Release;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Extensions\Contracts\ExtensionManagerContract;
use App\Core\Extensions\Enums\ExtensionStatus;
use App\Core\Extensions\Models\InstalledExtension;
use App\Core\Support\Money;
use App\Core\Support\Quantity;
use App\Core\Themes\Contracts\ThemeManagerContract;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Customers\Models\Customer;
use App\Modules\Inventory\Contracts\InventoryFulfillmentContract;
use App\Modules\Inventory\Enums\InventoryMovementType;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryLocation;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderManagementService;
use App\Modules\Payments\Contracts\PaymentProcessorContract;
use App\Modules\Payments\Contracts\RazorpayClientContract;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentMode;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Gateways\TestPaymentGateway;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\PaymentGatewaySettingsService;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Tests\Support\FakeRazorpayClient;
use Tests\TestCase;

/**
 * Production-release end-to-end scenarios. Each method maps to a release gate.
 * Do not mark incomplete scenarios as passed — skip only with an explicit reason.
 */
class ReleaseScenariosTest extends TestCase
{
    use RefreshDatabase;

    private FakeRazorpayClient $razorpay;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->razorpay = new FakeRazorpayClient;
        $this->app->instance(RazorpayClientContract::class, $this->razorpay);

        config([
            'mgv.shipping.flat_rate' => '5.0000',
            'mgv.shipping.free_from' => '9999',
        ]);
    }

    public function test_new_customer_places_successful_razorpay_order(): void
    {
        $this->configureStoreForRazorpay();
        $this->enableRazorpay();

        $customer = Customer::factory()->create([
            'name' => 'Razorpay Buyer',
            'email' => 'rzp-buyer@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);

        $product = Product::factory()->published()->create(['name' => 'Release Razorpay SKU']);
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['regular_price' => Money::of('199.0000'), 'sale_price' => null])->save();

        $this->actingAs($customer, 'customer')
            ->post(route('storefront.cart.items.store'), [
                'variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertRedirect();

        $this->actingAs($customer, 'customer')
            ->get(route('storefront.checkout'))
            ->assertOk();

        $response = $this->actingAs($customer, 'customer')
            ->post(route('storefront.checkout.store'), $this->checkoutPayload([
                'placement_key' => session('mgv.checkout.placement_key'),
                'email' => 'rzp-buyer@example.com',
                'customer_name' => 'Razorpay Buyer',
                'payment_method' => PaymentMethod::Razorpay->value,
            ]));

        $order = Order::query()->firstOrFail();
        $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();

        $this->assertSame((string) $customer->id, (string) $order->customer_id);
        $this->assertSame(PaymentMethod::Razorpay, $order->payment_method);
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame('INR', $order->currency);
        $response->assertRedirect(route('storefront.checkout.payment.razorpay', $payment->intent_id));

        $paymentId = $this->razorpay->nextPaymentId();
        $this->razorpay->seedPayment($paymentId, [
            'status' => 'captured',
            'amount' => (int) round((float) $order->grand_total * 100),
            'order_id' => $payment->transaction_reference,
            'currency' => 'INR',
        ]);

        $this->actingAs($customer, 'customer')
            ->post(route('storefront.checkout.payment.razorpay.verify', $payment->intent_id), [
                'razorpay_payment_id' => $paymentId,
                'razorpay_order_id' => $payment->transaction_reference,
                'razorpay_signature' => 'sig_release_ok',
            ])
            ->assertRedirect(route('storefront.checkout.confirmation', $order->id));

        $payment->refresh();
        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(OrderStatus::Processing, $order->status);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_guest_places_cod_order(): void
    {
        $product = Product::factory()->published()->create(['name' => 'COD Release Item']);
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['regular_price' => Money::of('40.0000'), 'sale_price' => null])->save();

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        $this->get(route('storefront.checkout'))->assertOk();

        $this->post(route('storefront.checkout.store'), $this->checkoutPayload([
            'placement_key' => session('mgv.checkout.placement_key'),
            'payment_method' => PaymentMethod::Cod->value,
        ]))->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertNull($order->customer_id);
        $this->assertSame(PaymentMethod::Cod, $order->payment_method);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertSame(OrderStatus::Processing, $order->status);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('cart_items', 0);

        $this->get(route('storefront.checkout.confirmation', $order))
            ->assertOk()
            ->assertSee($order->number);
    }

    public function test_payment_failure_leaves_order_unpaid(): void
    {
        $product = Product::factory()->published()->create();
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['regular_price' => Money::of('25.0000'), 'sale_price' => null])->save();

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        $this->get(route('storefront.checkout'));

        $this->post(route('storefront.checkout.store'), $this->checkoutPayload([
            'placement_key' => session('mgv.checkout.placement_key'),
            'payment_method' => PaymentMethod::Card->value,
        ]))->assertRedirect();

        $payment = Payment::query()->firstOrFail();
        $this->assertSame(PaymentStatus::Pending, $payment->status);

        $this->post(route('storefront.checkout.payment.fail', $payment->intent_id))
            ->assertRedirect(route('storefront.checkout.payment.failed', $payment->intent_id));

        $payment->refresh();
        $order = $payment->order()->firstOrFail();
        $this->assertSame(PaymentStatus::Failed, $payment->status);
        $this->assertSame(PaymentStatus::Failed, $order->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertNull($payment->paid_at);
    }

    public function test_duplicate_payment_webhook_does_not_duplicate_processing(): void
    {
        $this->enableRazorpay();
        $processor = app(PaymentProcessorContract::class);

        $order = Order::factory()->create([
            'grand_total' => Money::of('80.0000'),
            'currency' => 'INR',
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
        ]);
        $payment = $processor->initiate($order, 'razorpay', idempotencyKey: 'release-webhook-dup');

        $body = json_encode([
            'id' => 'evt_release_dup_1',
            'event' => 'payment.captured',
            'created_at' => time(),
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_release_dup',
                        'order_id' => $payment->transaction_reference,
                        'amount' => 8000,
                        'currency' => 'INR',
                        'status' => 'captured',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $signature = hash_hmac('sha256', $body, 'whsec_razorpay_test');

        $first = Request::create('/webhooks/payments/razorpay', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
        ], $body);
        $second = Request::create('/webhooks/payments/razorpay', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
        ], $body);

        $resultOne = $processor->handleWebhook('razorpay', $first);
        $resultTwo = $processor->handleWebhook('razorpay', $second);

        $this->assertTrue($resultOne->handled);
        $this->assertFalse($resultOne->duplicate);
        $this->assertTrue($resultTwo->handled);
        $this->assertTrue($resultTwo->duplicate);

        $payment->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame(1, $payment->events()->where('type', 'paid')->count());
    }

    public function test_two_checkouts_cannot_both_buy_last_available_item(): void
    {
        app(StoreSettingsContract::class)->update([
            'inventory_settings' => array_merge(
                app(StoreSettingsContract::class)->current()->inventory,
                [
                    'track_inventory' => true,
                    'allow_backorders' => false,
                    'stock_reduction_policy' => 'on_place',
                    'hide_out_of_stock' => false,
                ]
            ),
        ]);

        $product = Product::factory()->published()->create(['name' => 'Last Unit']);
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['regular_price' => Money::of('15.0000'), 'sale_price' => null])->save();

        $location = InventoryLocation::factory()->default()->create();
        InventoryItem::factory()->forVariant($variant)->create([
            'inventory_location_id' => $location->id,
            'on_hand' => 1,
            'reserved' => 0,
        ]);

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        $this->get(route('storefront.checkout'));
        $firstKey = session('mgv.checkout.placement_key');

        $this->post(route('storefront.checkout.store'), $this->checkoutPayload([
            'placement_key' => $firstKey,
            'email' => 'buyer-a@example.com',
            'payment_method' => PaymentMethod::Cod->value,
        ]))->assertRedirect();

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame('0.000', Quantity::of(InventoryItem::query()->where('product_variant_id', $variant->id)->value('on_hand')));

        // Second guest cannot add the sold-out unit to cart.
        $this->flushSession();
        $this->from(route('storefront.products.show', $product->slug))
            ->post(route('storefront.cart.items.store'), [
                'variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame('0.000', Quantity::of(InventoryItem::query()->where('product_variant_id', $variant->id)->value('on_hand')));
    }

    public function test_admin_cancels_unpaid_order(): void
    {
        Mail::fake();
        $admin = User::factory()->create();
        $admin->assignRole('store_owner');

        $order = Order::factory()->create([
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
            'payment_method' => PaymentMethod::Cod,
        ]);

        $this->actingAs($admin, 'web')
            ->post(route('admin.orders.cancel', $order), ['reason' => 'Release cancel gate'])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_admin_issues_partial_refund(): void
    {
        $this->enableTestGateway();
        $admin = User::factory()->create();
        $admin->assignRole('store_owner');

        $order = Order::factory()->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Paid,
            'grand_total' => Money::of('100.0000'),
        ]);

        $payment = Payment::factory()->create([
            'order_id' => $order->id,
            'gateway' => TestPaymentGateway::IDENTIFIER,
            'provider' => TestPaymentGateway::IDENTIFIER,
            'status' => PaymentStatus::Paid,
            'amount' => Money::of('100.0000'),
            'refunded_amount' => Money::zero(),
            'mode' => PaymentMode::Test,
            'paid_at' => now(),
        ]);

        app(OrderManagementService::class)->refund($order, '35.0000', 'Release partial refund', $admin->id);

        $payment->refresh();
        $order->refresh();
        $this->assertSame(PaymentStatus::PartiallyRefunded, $payment->status);
        $this->assertTrue(Money::equals((string) $payment->refunded_amount, '35.0000'));
        $this->assertSame(PaymentStatus::PartiallyRefunded, $order->payment_status);
        $this->assertSame(OrderStatus::Processing, $order->status);
    }

    public function test_inventory_is_restored_exactly_once_on_cancel(): void
    {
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
        $variant->forceFill(['regular_price' => Money::of('18.0000'), 'sale_price' => null])->save();

        $location = InventoryLocation::factory()->default()->create();
        InventoryItem::factory()->forVariant($variant)->create([
            'inventory_location_id' => $location->id,
            'on_hand' => 4,
            'reserved' => 0,
        ]);

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);
        $this->get(route('storefront.checkout'));
        $this->post(route('storefront.checkout.store'), $this->checkoutPayload([
            'placement_key' => session('mgv.checkout.placement_key'),
            'payment_method' => PaymentMethod::Cod->value,
        ]))->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame('2.000', Quantity::of(InventoryItem::query()->where('product_variant_id', $variant->id)->value('on_hand')));

        $admin = User::factory()->create();
        $admin->assignRole('store_owner');

        Mail::fake();
        $this->actingAs($admin, 'web')
            ->post(route('admin.orders.cancel', $order), ['reason' => 'Restock once'])
            ->assertRedirect();

        $this->assertSame('4.000', Quantity::of(InventoryItem::query()->where('product_variant_id', $variant->id)->value('on_hand')));

        // Second cancel/restore path must not double-restock.
        app(InventoryFulfillmentContract::class)->handleOrderCancelled($order->id);

        $this->assertSame('4.000', Quantity::of(InventoryItem::query()->where('product_variant_id', $variant->id)->value('on_hand')));
        $this->assertSame(
            1,
            InventoryMovement::query()
                ->where('reference_id', $order->id)
                ->where('type', InventoryMovementType::Restoration)
                ->where('quantity', '>', 0)
                ->count()
        );
    }

    public function test_customer_cannot_access_another_customers_order(): void
    {
        $owner = Customer::factory()->create();
        $intruder = Customer::factory()->create();
        $order = Order::factory()->create(['customer_id' => $owner->id]);

        $this->actingAs($intruder, 'customer')
            ->get(route('customer.orders.show', $order))
            ->assertNotFound();

        $this->get(route('storefront.checkout.confirmation', $order))
            ->assertNotFound();
    }

    public function test_extension_can_be_installed_and_disabled(): void
    {
        $extensions = app(ExtensionManagerContract::class);

        $extensions->install('mgv/hello-utility');
        $active = $extensions->activate('mgv/hello-utility');
        $this->assertSame(ExtensionStatus::Active, $active->status);
        $this->assertTrue($extensions->isActive('mgv/hello-utility'));

        $extensions->deactivate('mgv/hello-utility');
        $this->assertFalse($extensions->isActive('mgv/hello-utility'));
        $this->assertSame(
            ExtensionStatus::Installed,
            InstalledExtension::query()->where('identifier', 'mgv/hello-utility')->firstOrFail()->status,
        );
    }

    public function test_store_can_switch_themes_without_breaking_checkout(): void
    {
        $themes = app(ThemeManagerContract::class);
        $themes->activate('starter');
        $this->assertTrue($themes->isActive('starter'));

        $product = Product::factory()->published()->create(['name' => 'Theme Checkout Item']);
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['regular_price' => Money::of('22.0000'), 'sale_price' => null])->save();

        $this->get(route('storefront.home'))->assertOk();
        $this->get(route('storefront.products.show', $product->slug))->assertOk();

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        $this->get(route('storefront.checkout'))->assertOk();

        $this->post(route('storefront.checkout.store'), $this->checkoutPayload([
            'placement_key' => session('mgv.checkout.placement_key'),
            'payment_method' => PaymentMethod::Cod->value,
        ]))->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->get(route('storefront.checkout.confirmation', $order))
            ->assertOk()
            ->assertSee($order->number);

        $themes->deactivate('starter');
        $this->assertTrue($themes->isActive($themes->fallback()));
    }

    private function configureStoreForRazorpay(): void
    {
        app(StoreSettingsContract::class)->update([
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'order_settings' => array_merge(
                app(StoreSettingsContract::class)->current()->orders,
                [
                    'guest_checkout' => true,
                    'allow_cod' => true,
                    'allow_card' => true,
                    'allow_razorpay' => true,
                ]
            ),
        ]);
    }

    private function enableRazorpay(): void
    {
        app(PaymentGatewaySettingsService::class)->update('razorpay', [
            'is_enabled' => true,
            'mode' => PaymentMode::Test->value,
            'credentials' => [
                'key_id' => 'rzp_test_key_id',
                'key_secret' => 'rzp_test_key_secret',
                'webhook_secret' => 'whsec_razorpay_test',
            ],
        ]);
    }

    private function enableTestGateway(): void
    {
        app(PaymentGatewaySettingsService::class)->update(TestPaymentGateway::IDENTIFIER, [
            'is_enabled' => true,
            'mode' => PaymentMode::Test->value,
            'credentials' => ['api_key' => 'test_key'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function checkoutPayload(array $overrides = []): array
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
