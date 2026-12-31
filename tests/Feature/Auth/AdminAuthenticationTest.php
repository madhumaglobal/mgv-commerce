<?php

namespace Tests\Feature\Auth;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_login_page_credits_the_product_not_the_store_name(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Build with')
            ->assertSee('MGV Commerce')
            ->assertSee('Version '.trim((string) file_get_contents(base_path('VERSION'))))
            ->assertSee(rtrim((string) config('mgone.vendor_url'), '/').'/products/mgv-commerce', false)
            ->assertDontSee('/open-source/mgv-commerce');
    }

    public function test_admin_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@example.com',
            'password' => 'Password12345',
        ]);
        $user->assignRole('store_owner');

        $this->post('/admin/login', [
            'email' => 'owner@example.com',
            'password' => 'Password12345',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user, 'web');

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest('web');
    }

    public function test_unverified_admin_can_login_and_open_the_dashboard(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'unverified-owner@example.com',
            'password' => 'Password12345',
        ]);
        $user->assignRole('store_owner');

        $this->post('/admin/login', [
            'email' => 'unverified-owner@example.com',
            'password' => 'Password12345',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))->assertOk();
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_admin_email_change_does_not_block_dashboard_access(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@example.com',
            'password' => 'Password12345',
        ]);
        $user->assignRole('store_owner');

        $this->actingAs($user, 'web')
            ->patch(route('admin.profile.update'), [
                'name' => $user->name,
                'email' => 'updated-owner@example.com',
            ])
            ->assertRedirect();

        $this->get(route('admin.dashboard'))->assertOk();
        $this->assertSame('updated-owner@example.com', $user->fresh()->email);
    }

    public function test_inactive_admin_cannot_login(): void
    {
        $user = User::factory()->inactive()->create([
            'email' => 'inactive@example.com',
            'password' => 'Password12345',
        ]);
        $user->assignRole('store_owner');

        $this->post('/admin/login', [
            'email' => 'inactive@example.com',
            'password' => 'Password12345',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('web');
    }

    public function test_user_without_admin_access_cannot_login_to_admin(): void
    {
        $user = User::factory()->create([
            'email' => 'norole@example.com',
            'password' => 'Password12345',
        ]);

        $this->post('/admin/login', [
            'email' => 'norole@example.com',
            'password' => 'Password12345',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('web');
    }

    public function test_admin_login_is_rate_limited(): void
    {
        $user = User::factory()->create([
            'email' => 'limited@example.com',
            'password' => 'Password12345',
        ]);
        $user->assignRole('store_owner');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'email' => 'limited@example.com',
                'password' => 'wrong-password',
            ]);
        }

        $this->post('/admin/login', [
            'email' => 'limited@example.com',
            'password' => 'Password12345',
        ])->assertSessionHasErrors('email');
    }
}
