<?php

namespace Tests\Feature\Customers;

use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Models\CustomerAddress;
use App\Modules\Orders\Models\Order;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_normalizes_email_and_blocks_duplicates(): void
    {
        $this->post(route('customer.register.store'), [
            'name' => '  Pat   Customer ',
            'email' => 'Pat@Example.COM',
            'phone' => '+1 (555) 010-2030',
            'password' => 'Password12345',
            'password_confirmation' => 'Password12345',
        ])->assertRedirect();

        $customer = Customer::query()->where('email', 'pat@example.com')->firstOrFail();
        $this->assertSame('Pat Customer', $customer->name);
        $this->assertSame('+1 (555) 010-2030', $customer->phone);
        $this->assertSame('5550102030', $customer->phone_normalized);

        $this->post(route('customer.logout'));

        $this->post(route('customer.register.store'), [
            'name' => 'Other',
            'email' => 'PAT@example.com',
            'password' => 'Password12345',
            'password_confirmation' => 'Password12345',
        ])->assertSessionHasErrors('email');

        $this->post(route('customer.register.store'), [
            'name' => 'Same Mobile',
            'email' => 'same-mobile@example.com',
            'phone' => '5550102030',
            'password' => 'Password12345',
            'password_confirmation' => 'Password12345',
        ])->assertSessionHasErrors(['phone' => 'A customer with this mobile number already exists.']);
    }

    public function test_registration_can_be_disabled_via_store_settings(): void
    {
        app(StoreSettingsContract::class)->update([
            'customer_settings' => array_merge(
                app(StoreSettingsContract::class)->current()->customers,
                ['registration_enabled' => false]
            ),
        ]);

        $this->get(route('customer.register'))->assertNotFound();
        $this->post(route('customer.register.store'), [
            'name' => 'Blocked',
            'email' => 'blocked-reg@example.com',
            'password' => 'Password12345',
            'password_confirmation' => 'Password12345',
        ])->assertNotFound();
    }

    public function test_email_verification_can_be_skipped_via_store_settings(): void
    {
        app(StoreSettingsContract::class)->update([
            'customer_settings' => array_merge(
                app(StoreSettingsContract::class)->current()->customers,
                [
                    'registration_enabled' => true,
                    'require_email_verification' => false,
                ]
            ),
        ]);

        $this->post(route('customer.register.store'), [
            'name' => 'Verified Skip',
            'email' => 'skip-verify@example.com',
            'password' => 'Password12345',
            'password_confirmation' => 'Password12345',
        ])->assertRedirect(route('customer.dashboard'));

        $this->get(route('customer.dashboard'))->assertOk();
    }

    public function test_customer_can_verify_email_via_signed_link(): void
    {
        $customer = Customer::factory()->unverified()->create([
            'email' => 'verify-me@example.com',
            'password' => 'Password12345',
        ]);

        $this->actingAs($customer, 'customer');

        $url = URL::temporarySignedRoute(
            'customer.verification.verify',
            now()->addMinutes(60),
            ['id' => $customer->id, 'hash' => sha1($customer->email)]
        );

        $this->get($url)->assertRedirect();
        $this->assertNotNull($customer->fresh()->email_verified_at);
    }

    public function test_password_reset_link_uses_customer_route(): void
    {
        Notification::fake();

        $customer = Customer::factory()->create(['email' => 'reset@example.com']);

        $this->post(route('customer.password.email'), [
            'email' => 'Reset@Example.com',
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($customer, ResetPassword::class, function (ResetPassword $notification) use ($customer) {
            $url = $notification->toMail($customer)->actionUrl;

            return str_contains($url, '/account/reset-password/');
        });
    }

    public function test_dashboard_profile_and_address_book_are_customer_owned(): void
    {
        $customer = Customer::factory()->create(['password' => 'Password12345']);
        $other = Customer::factory()->create();
        $foreign = CustomerAddress::factory()->create(['customer_id' => $other->id]);

        Order::factory()->create([
            'customer_id' => $customer->id,
            'email' => $customer->email,
        ]);

        $this->actingAs($customer, 'customer')
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Hello, '.$customer->name);

        $this->actingAs($customer, 'customer')
            ->post(route('customer.addresses.store'), [
                'label' => 'Home',
                'name' => $customer->name,
                'line1' => '12 Market St',
                'city' => 'Austin',
                'postal_code' => '78701',
                'country_code' => 'us',
                'is_default_billing' => '1',
                'is_default_shipping' => '1',
            ])
            ->assertRedirect(route('customer.addresses.index'));

        $address = CustomerAddress::query()->where('customer_id', $customer->id)->firstOrFail();
        $this->assertSame('US', $address->country_code);
        $this->assertTrue($address->is_default_billing);

        $this->actingAs($customer, 'customer')
            ->delete(route('customer.addresses.destroy', $foreign))
            ->assertNotFound();

        $this->actingAs($customer, 'customer')
            ->patch(route('customer.profile.update'), [
                'name' => 'Pat Updated',
                'email' => $customer->email,
                'phone' => '555-010-1000',
            ])
            ->assertRedirect();

        $this->assertSame('Pat Updated', $customer->fresh()->name);
    }

    public function test_customer_can_anonymize_own_account(): void
    {
        $customer = Customer::factory()->create([
            'email' => 'leave@example.com',
            'password' => 'Password12345',
        ]);

        CustomerAddress::factory()->create(['customer_id' => $customer->id]);

        $this->actingAs($customer, 'customer')
            ->delete(route('customer.profile.destroy'), [
                'password' => 'Password12345',
            ])
            ->assertRedirect(route('storefront.home'));

        $this->assertGuest('customer');
        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
        $this->assertDatabaseMissing('customer_addresses', ['customer_id' => $customer->id]);
    }
}
