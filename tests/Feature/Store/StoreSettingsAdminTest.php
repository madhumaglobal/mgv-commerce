<?php

namespace Tests\Feature\Store;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Store\Contracts\StoreSettingsContract;
use App\Modules\Store\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreSettingsAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_authorized_admin_can_view_store_settings(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $this->actingAs($user, 'web')
            ->get(route('admin.store.settings.edit', 'general'))
            ->assertOk()
            ->assertSee('Store settings')
            ->assertSee('General')
            ->assertSee('Contact & address')
            ->assertSee('Maintenance');
    }

    public function test_unauthorized_user_cannot_view_store_settings(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $this->actingAs($user, 'web')
            ->get(route('admin.store.settings.edit', 'general'))
            ->assertForbidden();
    }

    public function test_admin_can_update_general_and_contact_settings(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $this->actingAs($user, 'web')
            ->put(route('admin.store.settings.update', 'general'), [
                'name' => 'Madhuma Storefront',
                'description' => 'Official MGV commerce store',
            ])
            ->assertRedirect(route('admin.store.settings.edit', 'general'))
            ->assertSessionHas('status');

        $this->actingAs($user, 'web')
            ->put(route('admin.store.settings.update', 'contact'), [
                'contact_email' => 'hello@madhuma.test',
                'contact_phone' => '+1 555 0100',
                'address_line1' => '100 Market St',
                'city' => 'Austin',
                'state' => 'TX',
                'postal_code' => '78701',
                'country' => 'us',
            ])
            ->assertRedirect(route('admin.store.settings.edit', 'contact'));

        $store = app(StoreSettingsContract::class)->current();

        $this->assertSame('Madhuma Storefront', $store->name);
        $this->assertSame('Official MGV commerce store', $store->description);
        $this->assertSame('hello@madhuma.test', $store->contactEmail);
        $this->assertSame('US', $store->country);
        $this->assertSame('Austin', $store->city);
    }

    public function test_validation_rejects_invalid_localization_payload(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $this->actingAs($user, 'web')
            ->from(route('admin.store.settings.edit', 'localization'))
            ->put(route('admin.store.settings.update', 'localization'), [
                'currency' => 'US',
                'currency_symbol' => '$',
                'timezone' => 'Not/AZone',
                'date_format' => 'invalid',
                'locale' => 'en',
            ])
            ->assertRedirect(route('admin.store.settings.edit', 'localization'))
            ->assertSessionHasErrors(['currency', 'timezone', 'date_format']);
    }

    public function test_localization_offers_known_currencies_and_rejects_unknown_codes(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $this->actingAs($user, 'web')
            ->get(route('admin.store.settings.edit', 'localization'))
            ->assertOk()
            ->assertSee('INR — Indian Rupee (₹)')
            ->assertSee('data-fill-value="₹"', false);

        $this->actingAs($user, 'web')
            ->put(route('admin.store.settings.update', 'localization'), [
                'currency' => 'ZZZ',
                'currency_symbol' => '$',
                'timezone' => 'UTC',
                'date_format' => 'Y-m-d',
                'locale' => 'en',
            ])
            ->assertSessionHasErrors('currency');
    }

    public function test_admin_can_choose_a_timezone_by_its_utc_offset(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $this->actingAs($user, 'web')
            ->get(route('admin.store.settings.edit', 'localization'))
            ->assertOk()
            ->assertSee('selected>(UTC+00:00) UTC</option>', false)
            ->assertSee('(UTC+05:30) Asia/Kolkata');

        $this->actingAs($user, 'web')
            ->put(route('admin.store.settings.update', 'localization'), [
                'currency' => 'INR',
                'currency_symbol' => '₹',
                'timezone' => 'Asia/Kolkata',
                'date_format' => 'd/m/Y',
                'locale' => 'en',
            ])
            ->assertRedirect(route('admin.store.settings.edit', 'localization'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Asia/Kolkata', app(StoreSettingsContract::class)->current()->timezone);

        $this->actingAs($user, 'web')
            ->get(route('admin.store.settings.edit', 'localization'))
            ->assertSee('selected>(UTC+05:30) Asia/Kolkata</option>', false);
    }

    public function test_admin_can_enable_maintenance_mode_for_storefront(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $this->actingAs($user, 'web')
            ->put(route('admin.store.settings.update', 'maintenance'), [
                'enabled' => '1',
                'message' => 'Back shortly for upgrades.',
                'allow_admin_access' => '1',
            ])
            ->assertRedirect(route('admin.store.settings.edit', 'maintenance'));

        $this->assertTrue(app(StoreSettingsContract::class)->isMaintenanceMode());

        auth('web')->logout();

        $this->get('/')
            ->assertStatus(503)
            ->assertSee('Back shortly for upgrades.');

        $this->actingAs($user, 'web')
            ->get('/')
            ->assertOk();
    }

    public function test_navigation_includes_store_settings_for_permitted_users(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        // Ensure a store exists so layout resolves the active name.
        app(StoreSettingsContract::class)->currentStore();

        $this->actingAs($user, 'web')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Store settings')
            ->assertSee(route('admin.store.settings.edit', 'general'), false);
    }

    public function test_email_password_is_not_rendered_in_admin_form(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        app(StoreSettingsContract::class)->update([
            'email_settings' => [
                'mail_password' => 'should-never-appear',
                'mail_from_address' => 'noreply@example.com',
            ],
        ]);

        $this->actingAs($user, 'web')
            ->get(route('admin.store.settings.edit', 'email'))
            ->assertOk()
            ->assertDontSee('should-never-appear')
            ->assertSee('noreply@example.com');
    }

    public function test_only_one_store_row_is_created_by_default_bootstrap(): void
    {
        app(StoreSettingsContract::class)->current();
        app(StoreSettingsContract::class)->current();

        $this->assertSame(1, Store::query()->count());
    }
}
