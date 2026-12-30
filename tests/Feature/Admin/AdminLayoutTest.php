<?php

namespace Tests\Feature\Admin;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_dashboard_renders_menu_icons_and_minimize_controls(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $this->actingAs($user, 'web')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Minimize navigation')
            ->assertSee('Maximize navigation')
            ->assertSee('data-admin-sidebar-collapse', false)
            ->assertSee('data-admin-sidebar-expand', false)
            ->assertSee('admin-nav-icon', false)
            ->assertSee('Dashboard')
            ->assertSee('Products')
            ->assertSee('Units')
            ->assertSee('View site')
            ->assertSee(route('storefront.home'), false)
            ->assertSee('data-admin-sidebar-tooltip', false)
            ->assertSee('data-admin-sidebar-label="Dashboard"', false)
            ->assertSee('data-admin-sidebar-label="Products"', false)
            ->assertSee('Version '.trim((string) file_get_contents(base_path('VERSION'))));
    }

    public function test_guest_is_redirected_from_the_dashboard(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }
}
