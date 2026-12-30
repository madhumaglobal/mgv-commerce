<?php

namespace Tests\Feature\Auth;

use App\Modules\Customers\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_login_and_logout(): void
    {
        $this->post('/account/register', [
            'name' => 'Pat Customer',
            'email' => 'pat@example.com',
            'password' => 'Password12345',
            'password_confirmation' => 'Password12345',
        ])->assertRedirect(route('customer.verification.notice'));

        $this->assertAuthenticated('customer');

        $customer = Customer::query()->where('email', 'pat@example.com')->first();
        $this->assertNotNull($customer);
        $this->assertTrue(password_verify('Password12345', $customer->password));

        $this->post('/account/logout')->assertRedirect(route('customer.login'));
        $this->assertGuest('customer');

        $customer->forceFill(['email_verified_at' => now()])->save();

        $this->post('/account/login', [
            'email' => 'pat@example.com',
            'password' => 'Password12345',
        ])->assertRedirect(route('customer.dashboard'));

        $this->assertAuthenticatedAs($customer, 'customer');
    }

    public function test_inactive_customer_cannot_login(): void
    {
        $customer = Customer::factory()->inactive()->create([
            'email' => 'blocked@example.com',
            'password' => 'Password12345',
        ]);

        $this->post('/account/login', [
            'email' => 'blocked@example.com',
            'password' => 'Password12345',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('customer');
    }

    public function test_customer_cannot_access_admin_dashboard(): void
    {
        $customer = Customer::factory()->create([
            'password' => 'Password12345',
        ]);

        $this->actingAs($customer, 'customer')
            ->get('/admin/dashboard')
            ->assertRedirect(route('admin.login'));
    }
}
