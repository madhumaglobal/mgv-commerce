<?php

namespace Tests\Feature\Themes;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Themes\StoreAppearance;
use App\Models\User;
use App\Modules\Categories\Models\Category;
use App\Modules\Content\Models\ContentPage;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppearanceSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_stores_without_saved_appearance_use_the_defaults(): void
    {
        $settings = app(StoreSettingsContract::class);
        $this->assertNull($settings->currentStore()->appearance_settings);
        $this->assertSame(StoreAppearance::defaults(), $settings->current()->appearance);

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee('--color-sf-accent:#0068D6;', false)
            ->assertSee('--color-sf-accent:#5CB8FF;', false)
            ->assertSee('src="'.asset('brand/madhuma-global-logo.webp').'"', false)
            ->assertSee('src="'.asset('brand/madhuma-global-logo-white.webp').'"', false)
            ->assertSee('<link rel="icon" href="'.asset('favicon.ico').'">', false)
            ->assertSee('--color-sf-on-accent:#FFFFFF;', false)
            ->assertSee('Built with');
    }

    public function test_uploaded_logo_and_favicon_replace_the_defaults(): void
    {
        app(StoreSettingsContract::class)->update(['logo_path' => 'store/logo.png', 'favicon_path' => 'store/favicon.png']);

        foreach (['/', '/no-such-page'] as $path) {
            $this->get($path)
                ->assertSee(asset('uploads/store/logo.png'), false)
                ->assertSee(asset('uploads/store/favicon.png'), false)
                ->assertDontSee('brand/madhuma-global-logo', false)
                ->assertDontSee(asset('favicon.ico'), false);
        }
    }

    public function test_admin_can_save_and_reset_appearance(): void
    {
        $this->actingAs($this->owner(), 'web')
            ->get(route('admin.themes.index'))
            ->assertOk()
            ->assertSee(route('admin.themes.appearance'), false);
        $this->get(route('admin.themes.appearance'))->assertOk()->assertSee('Website appearance');

        $payload = StoreAppearance::defaults();
        $payload['colors']['light']['primary'] = '#facc15';
        $payload['color_mode'] = 'dark';
        $payload['heading_font'] = 'playfair-display';
        $payload['announcement_enabled'] = '1';
        $payload['announcement_text'] = 'Holiday sale';
        $payload['announcement_link'] = '/products?sort=newest';
        $payload['footer_copyright'] = '© Shop Co';
        $payload['grid_columns'] = '5';
        unset($payload['sticky_header'], $payload['footer_pages']);

        $this->put(route('admin.themes.appearance.update'), $payload)
            ->assertRedirect(route('admin.themes.appearance'))
            ->assertSessionHasNoErrors();

        $saved = app(StoreSettingsContract::class)->current()->appearance;
        $this->assertSame('#FACC15', $saved['colors']['light']['primary']);
        $this->assertFalse($saved['sticky_header']);
        $this->assertSame([], $saved['footer_pages']);

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee('--color-sf-accent:#FACC15;', false)
            ->assertSee('--color-sf-on-accent:#111111;', false)
            ->assertSee('class="dark"', false)
            ->assertSee("'Playfair Display'", false)
            ->assertSee('Holiday sale')
            ->assertSee('© Shop Co');

        $this->delete(route('admin.themes.appearance.reset'))->assertRedirect(route('admin.themes.appearance'));
        $this->assertSame(StoreAppearance::defaults(), app(StoreSettingsContract::class)->current()->appearance);
    }

    public function test_invalid_colors_fonts_and_links_are_rejected(): void
    {
        $this->actingAs($this->owner(), 'web');

        $payload = StoreAppearance::defaults();
        $payload['colors']['light']['primary'] = 'red;}body{display:none';
        $payload['body_font'] = 'comic-sans';
        $payload['announcement_link'] = 'javascript:alert(1)';

        $this->put(route('admin.themes.appearance.update'), $payload)
            ->assertSessionHasErrors(['colors.light.primary', 'body_font', 'announcement_link']);

        foreach (['//evil.example', '/\\evil.example'] as $link) {
            $this->put(route('admin.themes.appearance.update'), [...StoreAppearance::defaults(), 'announcement_link' => $link])
                ->assertSessionHasErrors('announcement_link');
        }

        $this->assertNull(app(StoreSettingsContract::class)->currentStore()->appearance_settings);
    }

    public function test_users_without_theme_permission_cannot_change_appearance(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');
        $this->actingAs($user, 'web');

        $this->get(route('admin.themes.appearance'))->assertForbidden();
        $this->put(route('admin.themes.appearance.update'), StoreAppearance::defaults())->assertForbidden();
        $this->post(route('admin.themes.appearance.preview'), StoreAppearance::defaults())->assertForbidden();
        $this->delete(route('admin.themes.appearance.reset'))->assertForbidden();
    }

    public function test_preview_renders_safely_without_saving(): void
    {
        $this->actingAs($this->owner(), 'web');

        $this->post(route('admin.themes.appearance.preview'), [
            'colors' => ['light' => ['primary' => '#123456', 'text' => '</style><script>alert(1)</script>']],
            'radius' => ['bad'],
            'header_layout' => 'two_rows',
            'nav_links' => ['products'],
        ])
            ->assertOk()
            ->assertSee('--color-sf-accent:#123456;', false)
            ->assertSee('--color-sf-ink:#0B1B33;', false)
            ->assertSee('data-header-layout="two_rows"', false)
            ->assertDontSee('alert(1)');

        $this->assertNull(app(StoreSettingsContract::class)->currentStore()->appearance_settings);
    }

    public function test_header_and_footer_follow_the_saved_options(): void
    {
        Category::factory()->create(['name' => 'Garden Tools', 'slug' => 'garden-tools']);
        ContentPage::factory()->published()->create(['title' => 'Careers', 'slug' => 'careers']);
        $settings = app(StoreSettingsContract::class);

        $settings->update(['appearance_settings' => [
            'footer_columns' => ['about', 'pages'],
            'footer_pages' => ['careers'],
            'nav_links' => ['categories'],
            'search_style' => 'hidden',
        ]]);

        $this->get(route('storefront.contact'))
            ->assertOk()
            ->assertSee('Garden Tools')
            ->assertSee('Careers')
            ->assertDontSee(route('storefront.pages.show', 'privacy'), false)
            ->assertDontSee(route('storefront.brands.index'), false)
            ->assertDontSee(route('storefront.search'), false);

        $settings->update(['appearance_settings' => ['categories_dropdown' => false, 'footer_layout' => 'compact']]);

        $this->get(route('storefront.contact'))
            ->assertOk()
            ->assertDontSee('Garden Tools')
            ->assertSee('data-footer-layout="compact"', false);
    }

    public function test_public_error_pages_are_branded(): void
    {
        app(StoreSettingsContract::class)->update(['name' => 'Acme Goods']);

        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Acme Goods');
    }

    private function owner(): User
    {
        $owner = User::factory()->create();
        $owner->assignRole('store_owner');

        return $owner;
    }
}
