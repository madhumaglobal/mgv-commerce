<?php

namespace Tests\Feature\Themes;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Themes\Contracts\ThemeManagerContract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StarterThemeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_starter_theme_is_compatible_via_fallback_views(): void
    {
        $themes = app(ThemeManagerContract::class);
        $validation = $themes->validate('starter');

        $this->assertTrue($validation->compatible, implode(' ', $validation->errors));
        $this->assertNotEmpty($validation->warnings);
    }

    public function test_starter_theme_can_activate_and_deactivate_to_fallback(): void
    {
        $themes = app(ThemeManagerContract::class);
        $themes->activate('starter');
        $this->assertTrue($themes->isActive('starter'));
        $this->assertStringContainsString('starter', implode(' ', $themes->viteEntries()));

        $themes->deactivate('starter');
        $this->assertTrue($themes->isActive($themes->fallback()));
    }

    public function test_admin_can_activate_starter_theme(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('store_owner');

        $this->actingAs($admin, 'web')
            ->post(route('admin.themes.activate', 'starter'))
            ->assertRedirect(route('admin.themes.index'));

        $this->assertTrue(app(ThemeManagerContract::class)->isActive('starter'));
    }
}
