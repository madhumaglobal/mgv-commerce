<?php

namespace Tests\Feature\Themes;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Themes\Contracts\ThemeManagerContract;
use App\Core\Themes\ThemeDiscovery;
use App\Core\Themes\ThemeManager;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ThemeSystemTest extends TestCase
{
    use RefreshDatabase;

    private string $themesPath;

    private string $originalThemesPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->originalThemesPath = (string) config('mgv.themes.path', base_path('themes'));
        $this->themesPath = storage_path('framework/testing/themes-'.uniqid('', true));
        File::ensureDirectoryExists($this->themesPath);

        // Keep the real default theme available as fallback via symlink/copy of required files.
        File::copyDirectory(base_path('themes/default'), $this->themesPath.'/default');

        config([
            'mgv.themes.path' => $this->themesPath,
            'mgv.themes.fallback' => 'default',
            'mgv.theme' => 'default',
        ]);

        $this->app->forgetInstance(ThemeManagerContract::class);
        $this->app->forgetInstance(ThemeManager::class);
        $this->app->forgetInstance(ThemeDiscovery::class);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->themesPath);
        config(['mgv.themes.path' => $this->originalThemesPath]);
        parent::tearDown();
    }

    public function test_default_theme_is_discovered_and_compatible(): void
    {
        $themes = $this->app->make(ThemeManagerContract::class);

        $manifest = $themes->find('default');
        $this->assertNotNull($manifest);
        $this->assertSame('default', $manifest->id);
        $this->assertTrue($themes->validate('default')->compatible);
    }

    public function test_admin_can_list_and_activate_compatible_theme(): void
    {
        $this->writeTheme('acme', [
            'id' => 'acme',
            'name' => 'Acme Theme',
            'version' => '1.2.0',
            'author' => 'Acme Co',
            'description' => 'Third party theme',
            'min_core_version' => '1.0.0',
            'assets' => [
                'vite' => true,
                'css' => ['assets/css/storefront.css'],
                'js' => ['assets/js/storefront.js'],
            ],
            'required_views' => ['layouts.storefront', 'pages.home'],
        ], [
            'views/layouts/storefront.blade.php' => '<html><body>@yield("content")</body></html>',
            'views/pages/home.blade.php' => '@extends("theme::layouts.storefront") @section("content") Acme Home @endsection',
            'assets/css/storefront.css' => 'body{}',
            'assets/js/storefront.js' => '',
        ]);

        $user = User::factory()->create();
        $user->assignRole('store_manager');

        $this->actingAs($user, 'web')
            ->get(route('admin.themes.index'))
            ->assertOk()
            ->assertSee('Acme Theme')
            ->assertSee('MGV Default');

        $this->actingAs($user, 'web')
            ->post(route('admin.themes.activate', 'acme'))
            ->assertRedirect(route('admin.themes.index'))
            ->assertSessionHas('status');

        $this->assertSame('acme', $this->app->make(ThemeManagerContract::class)->active());
    }

    public function test_incompatible_theme_cannot_be_activated(): void
    {
        $this->writeTheme('broken', [
            'id' => 'broken',
            'name' => 'Broken',
            'version' => '1.0.0',
            'author' => 'Acme',
            'description' => 'Broken theme',
            'min_core_version' => '99.0.0',
        ], [
            'views/layouts/storefront.blade.php' => '<html></html>',
        ]);

        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $this->actingAs($user, 'web')
            ->from(route('admin.themes.index'))
            ->post(route('admin.themes.activate', 'broken'))
            ->assertRedirect(route('admin.themes.index'))
            ->assertSessionHasErrors('theme');

        $this->assertSame('default', $this->app->make(ThemeManagerContract::class)->active());
    }

    public function test_invalid_active_theme_falls_back_without_breaking_admin(): void
    {
        config(['mgv.theme' => 'does-not-exist']);

        $this->app->forgetInstance(ThemeManagerContract::class);
        $this->app->forgetInstance(ThemeManager::class);

        $themes = $this->app->make(ThemeManagerContract::class);
        $themes->register();

        $this->assertSame('default', $themes->active());

        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $this->actingAs($user, 'web')
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_storefront_pages_render_through_theme_interface(): void
    {
        $this->get(route('storefront.home'))->assertOk();
        $this->get(route('storefront.cart'))->assertOk()->assertSee('Cart');
        $this->get(route('storefront.checkout'))->assertOk()->assertSee('Checkout');
        $this->get(route('storefront.contact'))->assertOk()->assertSee('Contact');
        $this->get(route('storefront.pages.show', 'about'))->assertOk()->assertSee('About us');
        $this->get(route('customer.login'))->assertOk()->assertSee('Sign in');
    }

    public function test_fallback_theme_cannot_be_deactivated(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $this->actingAs($user, 'web')
            ->from(route('admin.themes.index'))
            ->post(route('admin.themes.deactivate', 'default'))
            ->assertRedirect(route('admin.themes.index'))
            ->assertSessionHasErrors('theme');
    }

    public function test_unauthorized_admin_cannot_manage_themes(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $this->actingAs($user, 'web')
            ->get(route('admin.themes.index'))
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @param  array<string, string>  $files
     */
    private function writeTheme(string $id, array $manifest, array $files): void
    {
        $root = $this->themesPath.'/'.$id;
        File::ensureDirectoryExists($root);

        File::put($root.'/theme.json', json_encode($manifest, JSON_PRETTY_PRINT));

        foreach ($files as $relative => $contents) {
            $path = $root.'/'.$relative;
            File::ensureDirectoryExists(dirname($path));
            File::put($path, $contents);
        }
    }
}
