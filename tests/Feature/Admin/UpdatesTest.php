<?php

namespace Tests\Feature\Admin;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UpdatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        config([
            'mgone.vendor_url' => 'https://madhumaglobal.com',
            'mgone.api_url' => 'https://madhumaglobal.com/api/v1',
            'mgone.phone_home_in_tests' => true,
        ]);
    }

    public function test_guest_is_redirected_from_the_updates_page(): void
    {
        $this->get(route('admin.updates.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_see_the_current_version_when_no_update_is_available(): void
    {
        Http::preventStrayRequests();
        $current = trim((string) file_get_contents(base_path('VERSION')));

        Http::fake([
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/updates/check' => Http::response([
                'data' => [
                    'latest_version' => $current,
                    'latest_release' => [
                        'version' => $current,
                        'changelog' => 'Current release.',
                    ],
                ],
            ]),
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/installations/check-in' => Http::response([
                'data' => ['installation_key' => 'mgi_test'],
            ], 201),
        ]);

        $this->actingAs($this->admin(), 'web')
            ->get(route('admin.updates.index'))
            ->assertOk()
            ->assertSee('Updates')
            ->assertSee('Check for updates')
            ->assertSee('Version')
            ->assertSee(trim((string) file_get_contents(base_path('VERSION'))))
            ->assertSee('is the latest known release');
    }

    public function test_admin_sees_a_newer_release_and_a_dashboard_notice(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/updates/check' => Http::response([
                'data' => [
                    'latest_version' => '0.6.0',
                    'latest_release' => [
                        'version' => '0.6.0',
                        'changelog' => 'Adds shipping labels.',
                    ],
                ],
            ]),
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/installations/check-in' => Http::response([
                'data' => ['installation_key' => 'mgi_test'],
            ], 201),
        ]);

        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->get(route('admin.updates.index'))
            ->assertOk()
            ->assertSee('0.6.0')
            ->assertSee('Adds shipping labels.')
            ->assertSee('https://madhumaglobal.com/products/mgv-commerce', false)
            ->assertSee('Open product page');

        $this->actingAs($admin, 'web')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('MGV Commerce 0.6.0 is available')
            ->assertSee('Review update');
    }

    public function test_check_for_updates_asks_madhuma_global_again(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/updates/check' => Http::sequence()
                ->push([
                    'data' => [
                        'latest_version' => trim((string) file_get_contents(base_path('VERSION'))),
                    ],
                ])
                ->push([
                    'data' => [
                        'latest_version' => '0.6.0',
                        'latest_release' => [
                            'version' => '0.6.0',
                            'changelog' => 'Adds shipping labels.',
                        ],
                    ],
                ]),
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/installations/check-in' => Http::response([
                'data' => ['installation_key' => 'mgi_test'],
            ], 201),
        ]);

        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->get(route('admin.updates.index'))
            ->assertOk()
            ->assertSee('is the latest known release');

        $this->actingAs($admin, 'web')
            ->post(route('admin.updates.check'))
            ->assertRedirect(route('admin.updates.index'))
            ->assertSessionHas('status', 'Checked for a new release.');

        $this->actingAs($admin, 'web')
            ->get(route('admin.updates.index'))
            ->assertOk()
            ->assertSee('0.6.0')
            ->assertSee('Adds shipping labels.');
    }

    public function test_updates_page_stays_available_when_madhuma_global_is_down(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/updates/check' => Http::failedConnection(),
            'https://madhumaglobal.com/api/v1/products/mgv-commerce/public/installations/check-in' => Http::failedConnection(),
        ]);

        $this->actingAs($this->admin(), 'web')
            ->get(route('admin.updates.index'))
            ->assertOk()
            ->assertSee('is the latest known release');
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        return $user;
    }
}
