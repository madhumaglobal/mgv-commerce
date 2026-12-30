<?php

namespace Tests\Feature\Content;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Content\Enums\HomepageSectionType;
use App\Modules\Content\Models\Banner;
use App\Modules\Content\Models\ContentPage;
use App\Modules\Content\Models\HomepageSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_can_manage_pages_banners_and_sections(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_manager');

        $this->actingAs($user, 'web')
            ->post(route('admin.content.pages.store'), [
                'title' => 'Careers',
                'slug' => 'careers',
                'body' => '<p>Join us</p><script>alert(1)</script>',
                'seo_title' => 'Careers SEO',
                'seo_description' => 'Work with us',
                'is_published' => '1',
                'sort_order' => 10,
            ])
            ->assertRedirect();

        $page = ContentPage::query()->where('slug', 'careers')->firstOrFail();
        $this->assertTrue($page->is_published);
        $this->assertStringNotContainsString('<script>', $page->body);
        $this->assertStringContainsString('<p>Join us</p>', $page->body);

        $this->actingAs($user, 'web')
            ->post(route('admin.content.banners.store'), [
                'name' => 'Spring promo',
                'title' => 'Spring sale',
                'subtitle' => 'Save more',
                'link_url' => '/products',
                'link_label' => 'Shop',
                'is_published' => '1',
                'sort_order' => 1,
            ])
            ->assertRedirect();

        $banner = Banner::query()->where('name', 'Spring promo')->firstOrFail();

        $section = HomepageSection::query()->firstOrCreate(
            ['type' => HomepageSectionType::PromotionalBanner->value],
            [
                'name' => HomepageSectionType::PromotionalBanner->label(),
                'is_enabled' => false,
                'sort_order' => 5,
                'config' => HomepageSectionType::PromotionalBanner->defaultConfig(),
            ]
        );

        $this->actingAs($user, 'web')
            ->put(route('admin.content.sections.update', $section), [
                'name' => 'Promo strip',
                'is_enabled' => '1',
                'sort_order' => 2,
                'config' => [
                    'banner_id' => $banner->id,
                    'title' => 'Limited offer',
                ],
            ])
            ->assertRedirect(route('admin.content.sections.edit', $section));

        $this->assertTrue($section->fresh()->is_enabled);
        $this->assertSame($banner->id, $section->fresh()->resolvedConfig()['banner_id']);
    }

    public function test_pages_index_lists_system_and_custom_pages(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_manager');

        ContentPage::factory()->system('about', 'About us')->create();
        ContentPage::factory()->published()->create(['title' => 'Careers']);

        $this->actingAs($user, 'web')
            ->get(route('admin.content.pages.index'))
            ->assertOk()
            ->assertSee('About us')
            ->assertSee('· System')
            ->assertSee('Careers');
    }

    public function test_system_pages_cannot_be_deleted_and_reserved_slugs_are_blocked(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $about = ContentPage::factory()->system('about', 'About us')->create();

        $this->actingAs($user, 'web')
            ->delete(route('admin.content.pages.destroy', $about))
            ->assertRedirect()
            ->assertSessionHasErrors('page');

        $this->actingAs($user, 'web')
            ->from(route('admin.content.pages.create'))
            ->post(route('admin.content.pages.store'), [
                'title' => 'Fake privacy',
                'slug' => 'privacy',
                'body' => '<p>Nope</p>',
            ])
            ->assertRedirect(route('admin.content.pages.create'))
            ->assertSessionHasErrors('slug');
    }

    public function test_unauthorized_user_cannot_manage_content(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $this->actingAs($user, 'web')
            ->get(route('admin.content.pages.index'))
            ->assertForbidden();
    }

    public function test_pages_and_sections_can_be_reordered(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_manager');

        $first = ContentPage::factory()->published()->create(['title' => 'First', 'sort_order' => 0]);
        $second = ContentPage::factory()->published()->create(['title' => 'Second', 'sort_order' => 1]);

        $this->actingAs($user, 'web')
            ->post(route('admin.content.pages.reorder'), [
                'sort' => [
                    $first->id => 5,
                    $second->id => 1,
                ],
            ])
            ->assertRedirect();

        $this->assertSame(0, $second->fresh()->sort_order);
        $this->assertSame(1, $first->fresh()->sort_order);
    }
}
