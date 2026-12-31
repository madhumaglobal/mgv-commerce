<?php

namespace Tests\Feature\Themes;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Categories\Models\Category;
use App\Modules\Content\Models\ContentPage;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_storefront_uses_the_default_header_and_footer_links(): void
    {
        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee('Products')
            ->assertSee('Categories')
            ->assertSee('Brands')
            ->assertSee('Contact')
            ->assertSee('About us')
            ->assertSee('Privacy policy');
    }

    public function test_admin_can_rename_reorder_and_add_public_menu_items(): void
    {
        ContentPage::factory()->published()->create(['title' => 'Careers', 'slug' => 'careers']);
        Category::factory()->create(['name' => 'Garden Tools', 'slug' => 'garden-tools']);

        $this->actingAs($this->owner(), 'web')
            ->get(route('admin.themes.menu'))
            ->assertOk()
            ->assertSee('Website menu')
            ->assertSee('Products');

        $this->put(route('admin.themes.menu.update'), [
            'location' => 'header',
            'items' => [
                ['id' => 'route:contact', 'type' => 'route', 'target' => 'contact', 'label' => 'Talk to us', 'visible' => '1'],
                ['id' => 'route:products', 'type' => 'route', 'target' => 'products', 'label' => 'Shop', 'visible' => '1'],
                ['id' => 'page:careers', 'type' => 'page', 'target' => 'careers', 'label' => 'Jobs', 'visible' => '1'],
                ['id' => 'category:garden-tools', 'type' => 'category', 'target' => 'garden-tools', 'label' => 'Garden', 'visible' => '1'],
            ],
            'add_type' => 'custom',
            'add_url' => 'https://example.com/blog',
            'add_label' => 'Blog',
            'add_new_tab' => '1',
        ])
            ->assertRedirect(route('admin.themes.menu', ['location' => 'header']))
            ->assertSessionHasNoErrors();

        $saved = app(StoreSettingsContract::class)->current()->storefrontMenus;
        $this->assertSame('Talk to us', $saved['header'][0]['label']);
        $this->assertSame('Blog', $saved['header'][4]['label']);
        $this->assertTrue($saved['header'][4]['new_tab']);

        $html = $this->get(route('storefront.home'))->assertOk()->getContent();
        $this->assertTrue(strpos($html, '>Talk to us<') < strpos($html, '>Shop<'));
        $this->get(route('storefront.home'))
            ->assertSee('Jobs')
            ->assertSee('Garden')
            ->assertSee('Blog')
            ->assertSee('https://example.com/blog', false);
    }

    public function test_hidden_and_removed_items_leave_the_public_menu(): void
    {
        $this->actingAs($this->owner(), 'web')
            ->put(route('admin.themes.menu.update'), [
                'location' => 'header',
                'items' => [
                    ['id' => 'route:products', 'type' => 'route', 'target' => 'products', 'label' => 'Products', 'visible' => '1'],
                    ['id' => 'route:brands', 'type' => 'route', 'target' => 'brands', 'label' => 'Brands', 'visible' => '0'],
                    ['id' => 'route:contact', 'type' => 'route', 'target' => 'contact', 'label' => 'Contact', 'visible' => '1', 'remove' => '1'],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->put(route('admin.themes.menu.update'), [
            'location' => 'footer_shop',
            'items' => [],
        ])->assertSessionHasNoErrors();
        $this->put(route('admin.themes.menu.update'), [
            'location' => 'footer_pages',
            'items' => [],
        ])->assertSessionHasNoErrors();

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee(route('storefront.products.index'), false)
            ->assertDontSee(route('storefront.brands.index'), false)
            ->assertDontSee(route('storefront.contact'), false);
    }

    public function test_footer_shop_and_information_menus_can_be_customized(): void
    {
        $this->actingAs($this->owner(), 'web')
            ->put(route('admin.themes.menu.update'), [
                'location' => 'footer_shop',
                'items' => [
                    ['id' => 'route:products', 'type' => 'route', 'target' => 'products', 'label' => 'Catalog', 'visible' => '1'],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->put(route('admin.themes.menu.update'), [
            'location' => 'footer_pages',
            'items' => [
                ['id' => 'page:about', 'type' => 'page', 'target' => 'about', 'label' => 'Our story', 'visible' => '1'],
            ],
        ])->assertSessionHasNoErrors();

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee('Catalog')
            ->assertSee('Our story')
            ->assertDontSee('Privacy policy');
    }

    public function test_unsafe_custom_links_are_rejected(): void
    {
        $this->actingAs($this->owner(), 'web')
            ->from(route('admin.themes.menu'))
            ->put(route('admin.themes.menu.update'), [
                'location' => 'header',
                'items' => [
                    ['id' => 'route:products', 'type' => 'route', 'target' => 'products', 'label' => 'Products', 'visible' => '1'],
                ],
                'add_type' => 'custom',
                'add_url' => 'javascript:alert(1)',
                'add_label' => 'Bad',
            ])
            ->assertRedirect(route('admin.themes.menu'))
            ->assertSessionHasErrors('add_target');

        $this->assertNull(app(StoreSettingsContract::class)->current()->storefrontMenus);
    }

    public function test_users_without_theme_permission_cannot_change_the_website_menu(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $this->actingAs($user, 'web')
            ->get(route('admin.themes.menu'))
            ->assertForbidden();

        $this->put(route('admin.themes.menu.update'), [
            'location' => 'header',
            'items' => [],
        ])->assertForbidden();
    }

    public function test_reset_restores_the_default_public_menu(): void
    {
        $settings = app(StoreSettingsContract::class);
        $settings->update(['storefront_menus' => [
            'header' => [
                ['id' => 'route:contact', 'type' => 'route', 'target' => 'contact', 'label' => 'Talk to us', 'visible' => true, 'new_tab' => false],
            ],
            'footer_shop' => [],
            'footer_pages' => [],
        ]]);

        $this->actingAs($this->owner(), 'web')
            ->put(route('admin.themes.menu.update'), [
                'location' => 'header',
                'reset' => '1',
            ])
            ->assertRedirect(route('admin.themes.menu', ['location' => 'header']));

        $this->assertNull($settings->currentStore()->fresh()->storefront_menus);

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee('Products')
            ->assertDontSee('Talk to us');
    }

    public function test_unpublished_pages_are_omitted_from_the_public_menu(): void
    {
        ContentPage::factory()->create(['title' => 'Secret page', 'slug' => 'secret-page', 'is_published' => false]);
        app(StoreSettingsContract::class)->update(['storefront_menus' => [
            'header' => [
                ['id' => 'page:secret-page', 'type' => 'page', 'target' => 'secret-page', 'label' => 'Secret page', 'visible' => true, 'new_tab' => false],
                ['id' => 'route:products', 'type' => 'route', 'target' => 'products', 'label' => 'Products', 'visible' => true, 'new_tab' => false],
            ],
            'footer_shop' => [],
            'footer_pages' => [],
        ]]);

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee('Products')
            ->assertDontSee('Secret page');
    }

    private function owner(): User
    {
        $owner = User::factory()->create();
        $owner->assignRole('store_owner');

        return $owner;
    }
}
