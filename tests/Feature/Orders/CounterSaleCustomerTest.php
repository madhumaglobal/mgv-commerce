<?php

namespace Tests\Feature\Orders;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Customers\Models\Customer;
use App\Modules\Inventory\Contracts\InventoryAdjustmentContract;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CounterSaleCustomerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_create_page_shows_optional_customer_fields(): void
    {
        $this->actingAs($this->cashier(), 'web')
            ->get(route('admin.counter-sale.create'))
            ->assertOk()
            ->assertSee('Mobile (optional)')
            ->assertSee('Customer name (optional)')
            ->assertSee('Email (optional)');
    }

    public function test_sale_without_customer_details_stays_a_walk_in(): void
    {
        $variant = $this->variantWithStock(5);

        $this->actingAs($this->cashier(), 'web')
            ->post(route('admin.counter-sale.store'), $this->sale($variant, 1))
            ->assertRedirect();

        $order = Order::query()->sole();
        $this->assertSame('Walk-in customer', $order->customer_name);
        $this->assertNull($order->customer_id);
        $this->assertNull($order->phone);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_sale_with_only_a_name_stays_a_walk_in(): void
    {
        $variant = $this->variantWithStock(5);

        $this->actingAs($this->cashier(), 'web')
            ->post(route('admin.counter-sale.store'), $this->sale($variant, 1, ['customer_name' => 'Asha']))
            ->assertRedirect();

        $order = Order::query()->sole();
        $this->assertSame('Asha', $order->customer_name);
        $this->assertNull($order->customer_id);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_lookup_returns_the_existing_customer_for_a_stored_mobile(): void
    {
        $customer = Customer::factory()->create([
            'name' => 'Meera Shah',
            'email' => 'meera@example.com',
            'phone' => '98765 43210',
        ]);

        $this->actingAs($this->cashier(), 'web')
            ->getJson(route('admin.counter-sale.customer', ['phone' => '+91 98765 43210']))
            ->assertOk()
            ->assertJsonPath('data.id', $customer->id)
            ->assertJsonPath('data.name', 'Meera Shah')
            ->assertJsonPath('data.email', 'meera@example.com')
            ->assertJsonPath('data.phone', '98765 43210');
    }

    public function test_lookup_returns_null_when_the_mobile_is_unknown(): void
    {
        $this->actingAs($this->cashier(), 'web')
            ->getJson(route('admin.counter-sale.customer', ['phone' => '9123456780']))
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_lookup_rejects_an_invalid_mobile(): void
    {
        $this->actingAs($this->cashier(), 'web')
            ->getJson(route('admin.counter-sale.customer', ['phone' => '123']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');
    }

    public function test_guests_are_redirected_from_customer_lookup(): void
    {
        $this->get(route('admin.counter-sale.customer', ['phone' => '9876543210']))
            ->assertRedirect(route('admin.login'));
    }

    public function test_users_who_cannot_manage_orders_cannot_look_up_customers(): void
    {
        $user = $this->cashier('product_manager');

        $this->actingAs($user, 'web')
            ->getJson(route('admin.counter-sale.customer', ['phone' => '9876543210']))
            ->assertForbidden();
    }

    public function test_sale_with_a_new_mobile_creates_and_attaches_the_customer(): void
    {
        $variant = $this->variantWithStock(5);

        $this->actingAs($this->cashier(), 'web')
            ->post(route('admin.counter-sale.store'), $this->sale($variant, 1, [
                'phone' => '99887 76655',
                'customer_name' => 'Ravi Kumar',
                'email' => 'ravi@example.com',
            ]))
            ->assertRedirect();

        $customer = Customer::query()->sole();
        $order = Order::query()->sole();

        $this->assertSame('Ravi Kumar', $customer->name);
        $this->assertSame('ravi@example.com', $customer->email);
        $this->assertSame('99887 76655', $customer->phone);
        $this->assertSame('9988776655', $customer->phone_normalized);
        $this->assertSame($customer->id, $order->customer_id);
        $this->assertSame('Ravi Kumar', $order->customer_name);
        $this->assertSame('99887 76655', $order->phone);
        $this->assertSame('ravi@example.com', $order->email);
        $this->assertSame($customer->id, $order->customer_snapshot['customer_id']);
    }

    public function test_sale_with_an_existing_mobile_attaches_that_customer(): void
    {
        $customer = Customer::factory()->create([
            'name' => 'Meera Shah',
            'email' => 'meera@example.com',
            'phone' => '9876543210',
        ]);
        $variant = $this->variantWithStock(5);

        $this->actingAs($this->cashier(), 'web')
            ->post(route('admin.counter-sale.store'), $this->sale($variant, 1, [
                'phone' => '+91 98765 43210',
            ]))
            ->assertRedirect();

        $order = Order::query()->sole();
        $this->assertDatabaseCount('customers', 1);
        $this->assertSame($customer->id, $order->customer_id);
        $this->assertSame('Meera Shah', $order->customer_name);
        $this->assertSame('meera@example.com', $order->email);
        $this->assertSame('+91 98765 43210', $order->phone);
    }

    public function test_sale_rejects_an_invalid_mobile(): void
    {
        $variant = $this->variantWithStock(5);

        $this->actingAs($this->cashier(), 'web')
            ->from(route('admin.counter-sale.create'))
            ->post(route('admin.counter-sale.store'), $this->sale($variant, 1, ['phone' => '12-34']))
            ->assertRedirect(route('admin.counter-sale.create'))
            ->assertSessionHasErrors(['phone' => 'Enter a valid mobile number.']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_sale_rejects_an_email_that_already_belongs_to_another_customer(): void
    {
        Customer::factory()->create(['email' => 'taken@example.com', 'phone' => '9000000001']);
        $variant = $this->variantWithStock(5);

        $this->actingAs($this->cashier(), 'web')
            ->from(route('admin.counter-sale.create'))
            ->post(route('admin.counter-sale.store'), $this->sale($variant, 1, [
                'phone' => '9000000002',
                'email' => 'taken@example.com',
            ]))
            ->assertRedirect(route('admin.counter-sale.create'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('customers', 1);
    }

    private function cashier(string $role = 'order_manager'): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function variantWithStock(int $quantity): ProductVariant
    {
        $variant = Product::factory()->published()->create()->variants()->firstOrFail();
        app(InventoryAdjustmentContract::class)->adjust($variant, ['absolute' => $quantity, 'reason' => 'Opening stock']);

        return $variant;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function sale(ProductVariant $variant, int $quantity, array $overrides = []): array
    {
        return [
            'sale_key' => (string) Str::ulid(),
            'items' => [['variant_id' => $variant->id, 'quantity' => $quantity]],
            'payment_method' => 'cash',
            ...$overrides,
        ];
    }
}
