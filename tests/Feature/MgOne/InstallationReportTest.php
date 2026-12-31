<?php

namespace Tests\Feature\MgOne;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InstallationReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        config([
            'app.url' => 'https://stormy-lightsteelblue-chamois-40.hostingersite.com',
            'mgone.vendor_url' => 'https://madhumaglobal.com',
            'mgone.api_url' => 'https://madhumaglobal.com/api/v1',
            'mgone.phone_home_in_tests' => true,
        ]);
    }

    public function test_admin_visit_reports_the_installed_domain_to_madhuma_global(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/updates/check' => Http::response([
                'data' => ['latest_version' => '0.5.0'],
            ]),
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/installations/check-in' => Http::response([
                'data' => [
                    'domain' => 'stormy-lightsteelblue-chamois-40.hostingersite.com',
                    'installation_key' => 'mgi_live_key',
                ],
            ], 201),
        ]);

        $this->actingAs($this->admin(), 'web')
            ->get('https://stormy-lightsteelblue-chamois-40.hostingersite.com/admin')
            ->assertOk();

        Http::assertSent(function ($request) {
            return $request->url() === 'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/installations/check-in'
                && $request['domain'] === 'stormy-lightsteelblue-chamois-40.hostingersite.com'
                && $request['product_version'] === trim((string) file_get_contents(base_path('VERSION')));
        });

        $stored = json_decode((string) file_get_contents((string) config('mgone.installation_store_path')), true);
        $this->assertSame('mgi_live_key', $stored['installation_key'] ?? null);
    }

    public function test_repeat_admin_visit_does_not_check_in_again_within_a_day(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/updates/check' => Http::response([
                'data' => ['latest_version' => '0.5.0'],
            ]),
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/installations/check-in' => Http::response([
                'data' => ['installation_key' => 'mgi_live_key'],
            ], 201),
        ]);

        $admin = $this->admin();

        $this->actingAs($admin, 'web')->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin, 'web')->get(route('admin.dashboard'))->assertOk();

        Http::assertSentCount(2);
    }

    public function test_dashboard_still_loads_when_installation_check_in_fails(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/updates/check' => Http::response([
                'data' => ['latest_version' => '0.5.0'],
            ]),
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/installations/check-in' => Http::failedConnection(),
        ]);

        $this->actingAs($this->admin(), 'web')
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        return $user;
    }
}
