<?php

namespace Tests\Feature;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\SiteProLicense;
use App\Models\User;
use App\Services\MgOne\ProductProLicense;
use App\Services\MgOne\VendorSupportAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminProBannerAndServicesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        config([
            'mgone.vendor_url' => 'https://madhumaglobal.com',
            'mgone.api_url' => 'https://madhumaglobal.com/api/v1',
            'app.url' => 'http://localhost:8000',
        ]);
    }

    public function test_free_admin_pages_always_show_the_upgrade_banner_and_service_requests(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Upgrade to Pro')
            ->assertSee('Request Setup')
            ->assertSee('Request Quote')
            ->assertSee('I have a license')
            ->assertSee('https://madhumaglobal.com/products/mgv-commerce')
            ->assertSee('service=managed-setup')
            ->assertSee('service=custom-quote')
            ->assertSee('mgv-pro-banner__upgrade', false)
            ->assertSee('mgv-pro-banner__setup', false)
            ->assertSee('mgv-pro-banner__quote', false)
            ->assertSee('Services')
            ->assertSee('Pro license')
            ->assertSee('Dismiss')
            ->assertSee('mgv-pro-banner__dismiss', false)
            ->assertDontSee('$99');

        $this->actingAs($admin, 'web')
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Upgrade to Pro')
            ->assertSee('Request Setup')
            ->assertSee('Request Quote');
    }

    public function test_services_page_lists_plan_and_professional_requests(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->get(route('admin.services.index'))
            ->assertOk()
            ->assertSee('Upgrade to Pro')
            ->assertSee('Request Setup')
            ->assertSee('Request Quote')
            ->assertSee('Different service requests')
            ->assertSee('Custom Apps')
            ->assertSee('AI chatbots and agents')
            ->assertSee('mgv-support-service--upgrade', false)
            ->assertSee('mgv-support-service--setup', false)
            ->assertSee('mgv-support-service--quote', false);
    }

    public function test_activating_a_valid_license_hides_the_upgrade_banner(): void
    {
        Http::fake([
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/pro/validate' => Http::response([
                'data' => [
                    'valid' => true,
                    'does_not_gate_core' => true,
                    'expires_at' => '2027-12-21T00:00:00+00:00',
                    'product_slug' => 'mgv-commerce',
                ],
            ], 200),
        ]);

        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->post(route('admin.license.activate'), [
                'license_key' => 'MGVC-TEST-KEY1-ABCDEFGH',
            ])
            ->assertRedirect(route('admin.license.index'));

        $this->assertTrue(SiteProLicense::query()->where('product_code', 'mgv-commerce')->exists());
        $this->assertSame('MGVC-TEST-KE', app(ProductProLicense::class)->prefix());

        $this->actingAs($admin, 'web')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('This site is on the free MGV Commerce edition')
            ->assertDontSee('I have a license');

        $this->actingAs($admin, 'web')
            ->get(route('admin.license.index'))
            ->assertOk()
            ->assertSee('Pro is active');

        $this->actingAs($admin, 'web')
            ->post(route('admin.license.remove'))
            ->assertRedirect(route('admin.license.index'));

        $this->assertFalse(SiteProLicense::query()->where('product_code', 'mgv-commerce')->exists());

        $this->actingAs($admin, 'web')
            ->get(route('admin.dashboard'))
            ->assertSee('Upgrade to Pro');
    }

    public function test_invalid_license_keeps_the_upgrade_banner(): void
    {
        Http::fake([
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/pro/validate' => Http::response([
                'data' => [
                    'valid' => false,
                    'does_not_gate_core' => true,
                    'expires_at' => null,
                    'product_slug' => 'mgv-commerce',
                ],
            ], 200),
        ]);

        $this->actingAs($this->admin(), 'web')
            ->from(route('admin.license.index'))
            ->post(route('admin.license.activate'), [
                'license_key' => 'MGVC-NOT-A-REAL-KEY',
            ])
            ->assertRedirect(route('admin.license.index'));

        $this->assertFalse(SiteProLicense::query()->where('product_code', 'mgv-commerce')->exists());

        $this->actingAs($this->admin(), 'web')
            ->get(route('admin.dashboard'))
            ->assertSee('Upgrade to Pro');
    }

    public function test_connecting_a_support_account_does_not_grant_pro(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->withSession([
                VendorSupportAccount::SESSION_TOKEN => 'mgc_test_token',
                VendorSupportAccount::SESSION_USER => [
                    'id' => '01USER',
                    'name' => 'Store Owner',
                    'email' => 'owner@example.com',
                ],
            ])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Upgrade to Pro')
            ->assertSee('I have a license');
    }

    public function test_guests_cannot_open_services_or_license_pages(): void
    {
        $this->get(route('admin.services.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.license.index'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.license.activate'), ['license_key' => 'MGVC-HIJACKED-KEY'])
            ->assertRedirect(route('admin.login'));
    }

    public function test_signed_in_admin_can_open_a_prefilled_setup_request(): void
    {
        Http::fake([
            'https://madhumaglobal.com/api/v1/portal/tickets' => Http::response([
                'error' => ['code' => 'unauthorized', 'message' => 'Sign in'],
            ], 401),
        ]);

        $this->actingAs($this->admin(), 'web')
            ->withSession([
                VendorSupportAccount::SESSION_TOKEN => 'mgc_test_token',
                VendorSupportAccount::SESSION_USER => [
                    'id' => '01USER',
                    'name' => 'Store Owner',
                    'email' => 'owner@example.com',
                ],
            ])
            ->get(route('admin.support.create', ['service' => 'managed-setup']))
            ->assertOk()
            ->assertSee('Request Setup')
            ->assertSee('name="service"', false)
            ->assertSee('managed-setup');
    }

    protected function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        return $user;
    }
}
