<?php

namespace Tests\Feature\Customers;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Customers\Models\Customer;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerLoginSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_turn_customer_login_and_registration_off_and_on(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $owner = User::factory()->create();
        $owner->assignRole('store_owner');

        $this->actingAs($owner, 'web')
            ->get(route('admin.store.settings.edit', 'customers'))
            ->assertOk()
            ->assertSee('Allow customer login on the website')
            ->assertSee('Allow customer registration');

        $this->put(route('admin.store.settings.update', 'customers'), [])
            ->assertRedirect(route('admin.store.settings.edit', 'customers'));

        $store = app(StoreSettingsContract::class)->current();
        $this->assertFalse($store->allowsCustomerLogin());
        $this->assertFalse($store->allowsCustomerRegistration());

        $this->put(route('admin.store.settings.update', 'customers'), ['login_enabled' => '1', 'registration_enabled' => '1']);

        $store = app(StoreSettingsContract::class)->current();
        $this->assertTrue($store->allowsCustomerLogin());
        $this->assertTrue($store->allowsCustomerRegistration());
    }

    public function test_storefront_links_to_the_customer_account_by_default(): void
    {
        $this->get(route('storefront.home'))->assertOk()->assertSee(route('customer.login'), false);
        $this->get(route('customer.login'))->assertOk()->assertSee(route('customer.register'), false);
    }

    public function test_turning_off_registration_hides_only_the_register_link(): void
    {
        $this->updateCustomers(['registration_enabled' => false]);

        $this->get(route('customer.login'))
            ->assertOk()
            ->assertSee(route('customer.password.request'), false)
            ->assertDontSee(route('customer.register'), false);
    }

    public function test_turning_off_login_removes_account_pages_from_the_storefront(): void
    {
        $customer = Customer::factory()->create(['password' => 'Password12345']);
        $this->updateCustomers(['login_enabled' => false, 'registration_enabled' => true]);

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertDontSee(route('customer.login'), false)
            ->assertDontSee(route('customer.dashboard'), false);

        foreach (['customer.login', 'customer.register', 'customer.password.request', 'customer.dashboard', 'customer.orders.index'] as $route) {
            $this->get(route($route))->assertNotFound();
        }

        $this->post(route('customer.login.store'), ['email' => $customer->email, 'password' => 'Password12345'])->assertNotFound();
        $this->post(route('customer.register.store'), [
            'name' => 'New Shopper',
            'email' => 'new@example.com',
            'password' => 'Password12345',
            'password_confirmation' => 'Password12345',
        ])->assertNotFound();

        $this->assertGuest('customer');
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_signed_in_customers_are_signed_out_when_login_is_off(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $owner = User::factory()->create();
        $owner->assignRole('store_owner');
        $this->updateCustomers(['login_enabled' => false]);

        $this->actingAs($owner, 'web')
            ->actingAs(Customer::factory()->create(), 'customer')
            ->get(route('storefront.home'))
            ->assertOk();

        $this->assertGuest('customer');
        $this->assertAuthenticatedAs($owner, 'web');
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_checkout_stays_open_to_guests_when_login_is_off(): void
    {
        $settings = app(StoreSettingsContract::class);
        $settings->update(['order_settings' => [...$settings->current()->orders, 'guest_checkout' => false]]);
        $this->updateCustomers(['login_enabled' => false]);
        $variant = Product::factory()->published()->create()->variants()->firstOrFail();

        $this->post(route('storefront.cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 1]);

        $this->get(route('storefront.checkout'))
            ->assertOk()
            ->assertDontSee(route('customer.login'), false);
    }

    /**
     * @param  array<string, bool>  $values
     */
    private function updateCustomers(array $values): void
    {
        $settings = app(StoreSettingsContract::class);
        $settings->update(['customer_settings' => [...$settings->current()->customers, ...$values]]);
    }
}
