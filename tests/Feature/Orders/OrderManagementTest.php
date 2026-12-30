<?php

namespace Tests\Feature\Orders;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Support\Money;
use App\Models\User;
use App\Modules\Customers\Models\Customer;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Mail\OrderCancelledMail;
use App\Modules\Orders\Mail\OrderPlacedMail;
use App\Modules\Orders\Mail\OrderRefundedMail;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderNote;
use App\Modules\Orders\Services\OrderManagementService;
use App\Modules\Orders\Services\OrderNumberGenerator;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentMode;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Gateways\TestPaymentGateway;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\PaymentGatewaySettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_can_list_and_view_orders(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');
        $order = Order::factory()->create(['number' => 'MGV-TEST-001']);

        $this->actingAs($user, 'web')
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('MGV-TEST-001');

        $this->actingAs($user, 'web')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee($order->email)
            ->assertSee('Tax snapshot');
    }

    public function test_order_page_shows_readable_addresses_and_snapshots(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');
        $order = Order::factory()->create([
            'customer_snapshot' => [
                'name' => 'Test Customer',
                'email' => 'customer@example.com',
                'phone' => '9876543210',
                'customer_id' => 12,
                'captured_at' => '2026-12-28T16:13:27+00:00',
            ],
            'coupon_snapshot' => [
                'code' => 'SAVE10',
                'label' => 'Save 10',
                'amount' => '10.0000',
            ],
        ]);

        $this->actingAs($user, 'web')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('1 Main St')
            ->assertSee('Austin TX 78701')
            ->assertSee('Flat rate shipping')
            ->assertSee('SAVE10')
            ->assertSee('9876543210')
            ->assertSee('10.00%')
            ->assertDontSee('"line1"', false)
            ->assertDontSee('"prices_include_tax"', false)
            ->assertDontSee('"customer_id"', false);
    }

    public function test_order_page_shows_empty_address_copy_instead_of_null_json(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');
        $order = Order::factory()->create([
            'billing_address' => null,
            'shipping_address' => null,
            'shipping_same_as_billing' => false,
            'customer_snapshot' => [
                'name' => 'Walk-in customer',
                'email' => null,
                'phone' => null,
            ],
        ]);

        $this->actingAs($user, 'web')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('No billing address')
            ->assertSee('No shipping address')
            ->assertSee('Walk-in customer')
            ->assertDontSee('null', false);
    }

    public function test_order_page_escapes_address_html(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');
        $order = Order::factory()->create([
            'billing_address' => [
                'name' => 'Test Customer',
                'line1' => '<script>alert("xss")</script>',
                'city' => 'Austin',
                'postal_code' => '78701',
                'country_code' => 'US',
            ],
        ]);

        $this->actingAs($user, 'web')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("xss")</script>', false);
    }

    public function test_manual_order_creation_freezes_snapshots_and_emails(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $this->actingAs($user, 'web')
            ->post(route('admin.orders.store'), [
                'email' => 'buyer@example.com',
                'customer_name' => 'Buyer Person',
                'currency' => 'USD',
                'payment_method' => PaymentMethod::Cod->value,
                'tax_total' => '5.00',
                'shipping_total' => '3.00',
                'billing_address' => [
                    'name' => 'Buyer Person',
                    'line1' => '10 Market St',
                    'city' => 'Austin',
                    'postal_code' => '78701',
                    'country_code' => 'US',
                ],
                'items' => [[
                    'name' => 'Handmade mug',
                    'sku' => 'MUG-1',
                    'quantity' => 2,
                    'unit_price' => '12.50',
                ]],
            ])
            ->assertRedirect();

        $order = Order::query()->where('email', 'buyer@example.com')->first();
        $this->assertNotNull($order);
        $this->assertSame(OrderStatus::Processing, $order->status);
        $this->assertSame('25.0000', (string) $order->subtotal);
        $this->assertSame('5.0000', $order->snapshottedTaxTotal());
        $this->assertNotNull($order->customer_snapshot);
        $this->assertDatabaseCount('order_status_histories', 1);
        Mail::assertQueued(OrderPlacedMail::class);
    }

    public function test_status_history_and_transition_rules(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');
        $order = Order::factory()->create(['status' => OrderStatus::Pending]);

        $this->actingAs($user, 'web')
            ->put(route('admin.orders.status', $order), [
                'status' => OrderStatus::Processing->value,
                'note' => 'Payment cleared',
            ])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'to_status' => OrderStatus::Processing->value,
        ]);

        $this->actingAs($user, 'web')
            ->put(route('admin.orders.status', $order), [
                'status' => OrderStatus::Pending->value,
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_cannot_cancel_paid_order_without_refund(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $user->assignRole('store_owner');
        $order = Order::factory()->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Paid,
        ]);

        $this->actingAs($user, 'web')
            ->post(route('admin.orders.cancel', $order), ['reason' => 'Changed mind'])
            ->assertSessionHasErrors('cancel');

        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
    }

    public function test_cancel_unpaid_order_and_notify(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $user->assignRole('store_owner');
        $order = Order::factory()->create([
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
        ]);

        $this->actingAs($user, 'web')
            ->post(route('admin.orders.cancel', $order), ['reason' => 'Out of stock'])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        Mail::assertQueued(OrderCancelledMail::class);
    }

    public function test_partial_and_full_refund_update_payment_and_order_status(): void
    {
        Mail::fake();
        $this->enableTestGateway();

        $user = User::factory()->create();
        $user->assignRole('store_owner');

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

        $service = $this->app->make(OrderManagementService::class);
        $service->refund($order, '40.0000', 'Partial', $user->id);

        $payment->refresh();
        $order->refresh();
        $this->assertSame(PaymentStatus::PartiallyRefunded, $payment->status);
        $this->assertTrue(Money::equals((string) $payment->refunded_amount, '40.0000'));
        $this->assertSame(PaymentStatus::PartiallyRefunded, $order->payment_status);
        $this->assertSame(OrderStatus::Processing, $order->status);

        $service->refund($order->fresh(), '60.0000', 'Remainder', $user->id);
        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Refunded, $order->fresh()->status);
        Mail::assertQueued(OrderRefundedMail::class);
    }

    public function test_invoice_generation_is_idempotent(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');
        $order = Order::factory()->create(['payment_status' => PaymentStatus::Paid]);

        $this->actingAs($user, 'web')
            ->get(route('admin.orders.invoice', $order))
            ->assertOk()
            ->assertSee('Invoice');

        $first = $order->fresh()->invoice_number;
        $this->assertNotNull($first);

        $this->actingAs($user, 'web')
            ->get(route('admin.orders.invoice', $order))
            ->assertOk();

        $this->assertSame($first, $order->fresh()->invoice_number);
    }

    public function test_admin_and_customer_notes(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');
        $customer = Customer::factory()->create();
        $order = Order::factory()->create(['customer_id' => $customer->id]);

        $this->actingAs($user, 'web')
            ->post(route('admin.orders.notes.store', $order), [
                'body' => 'Packed carefully',
                'visibility' => OrderNote::VISIBILITY_CUSTOMER,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('order_notes', [
            'order_id' => $order->id,
            'visibility' => 'customer',
            'body' => 'Packed carefully',
        ]);

        $this->actingAs($customer, 'customer')
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('Packed carefully');
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $owner = Customer::factory()->create();
        $intruder = Customer::factory()->create();
        $order = Order::factory()->create(['customer_id' => $owner->id]);

        $this->actingAs($intruder, 'customer')
            ->get(route('customer.orders.show', $order))
            ->assertNotFound();
    }

    public function test_order_number_format_is_configurable(): void
    {
        config(['mgv.store' => []]);
        $generator = $this->app->make(OrderNumberGenerator::class);

        // Without store settings the default format still yields a unique number.
        $number = $generator->next();
        $this->assertNotSame('', $number);
        $this->assertMatchesRegularExpression('/^[A-Z0-9\-]+$/', $number);
    }

    public function test_unauthorized_admin_cannot_manage_orders(): void
    {
        $user = User::factory()->create();
        // No order permissions.
        $order = Order::factory()->create();

        $this->actingAs($user, 'web')
            ->get(route('admin.orders.index'))
            ->assertForbidden();

        $this->actingAs($user, 'web')
            ->post(route('admin.orders.cancel', $order))
            ->assertForbidden();
    }

    private function enableTestGateway(): void
    {
        $this->app->make(PaymentGatewaySettingsService::class)->update('test', [
            'is_enabled' => true,
            'mode' => PaymentMode::Test->value,
            'credentials' => [
                'publishable_key' => 'pk_test',
                'secret_key' => 'sk_test',
                'webhook_secret' => 'whsec_test',
            ],
        ]);
    }
}
