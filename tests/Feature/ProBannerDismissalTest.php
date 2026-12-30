<?php

namespace Tests\Feature;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Services\MgOne\ProBannerDismissal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProBannerDismissalTest extends TestCase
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
            'app.timezone' => 'UTC',
            'mgv.store.timezone' => 'UTC',
        ]);
    }

    public function test_dismissing_the_upgrade_banner_hides_it_for_the_rest_of_the_day(): void
    {
        $this->travelTo('2026-12-28 10:00:00');

        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->from(route('admin.dashboard'))
            ->post(route('admin.pro-banner.dismiss'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertCookie(ProBannerDismissal::COOKIE, '2026-12-28');

        $this->actingAs($admin, 'web')
            ->withCookie(ProBannerDismissal::COOKIE, '2026-12-28')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('This site is on the free MGV Commerce edition')
            ->assertDontSee('mgv-pro-banner__upgrade', false);

        $this->actingAs($admin, 'web')
            ->withCookie(ProBannerDismissal::COOKIE, '2026-12-28')
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertDontSee('This site is on the free MGV Commerce edition');
    }

    public function test_the_upgrade_banner_returns_the_next_day(): void
    {
        $this->travelTo('2026-12-29 00:05:00');

        $this->actingAs($this->admin(), 'web')
            ->withCookie(ProBannerDismissal::COOKIE, '2026-12-28')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Upgrade to Pro')
            ->assertSee('This site is on the free MGV Commerce edition');
    }

    public function test_guests_cannot_dismiss_the_upgrade_banner(): void
    {
        $this->post(route('admin.pro-banner.dismiss'))
            ->assertRedirect(route('admin.login'))
            ->assertCookieMissing(ProBannerDismissal::COOKIE);
    }

    protected function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        return $user;
    }
}
