<?php

namespace Tests\Feature\Content;

use App\Modules\Catalog\Models\Product;
use App\Modules\Content\Enums\HomepageSectionType;
use App\Modules\Content\Models\Banner;
use App\Modules\Content\Models\ContentPage;
use App\Modules\Content\Models\HomepageSection;
use App\Modules\Content\Services\HomepageSectionService;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_enabled_predefined_sections(): void
    {
        app(HomepageSectionService::class)->ensureDefaults();

        Product::factory()->published()->create([
            'name' => 'Featured Lamp',
            'is_featured' => true,
        ]);
        Product::factory()->published()->create([
            'name' => 'Newest Chair',
        ]);

        HomepageSection::query()->where('type', HomepageSectionType::CustomText->value)->update([
            'is_enabled' => true,
            'config' => [
                'title' => 'Our story',
                'body' => '<p>Safe <strong>copy</strong><script>bad()</script></p>',
            ],
        ]);

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee('Featured Lamp')
            ->assertSee('Newest Chair')
            ->assertSee('Our story')
            ->assertSee('Safe')
            ->assertDontSee('<script>', false)
            ->assertSee('Built with')
            ->assertSee('MGV Commerce')
            ->assertSee(rtrim((string) config('mgone.vendor_url'), '/').'/products/mgv-commerce', false)
            ->assertDontSee('/open-source/mgv-commerce');
    }

    public function test_storefront_build_with_credit_keeps_the_product_name_when_the_store_name_changes(): void
    {
        app(StoreSettingsContract::class)->update([
            'name' => 'Acme Outdoor Store',
        ]);

        $html = $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee('Acme Outdoor Store')
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/Built with\s*<a href="'.preg_quote(rtrim((string) config('mgone.vendor_url'), '/').'/products/mgv-commerce', '/').'"[^>]*>MGV Commerce<\/a>/',
            $html
        );
        $this->assertStringNotContainsString('Built with Acme Outdoor Store', $html);
    }

    public function test_published_pages_render_and_unpublished_are_hidden(): void
    {
        ContentPage::factory()->system('about', 'About us')->create([
            'body' => '<p>About body</p>',
        ]);
        ContentPage::factory()->create([
            'title' => 'Draft page',
            'slug' => 'draft-page',
            'is_published' => false,
            'body' => '<p>Secret</p>',
        ]);
        ContentPage::factory()->published()->create([
            'title' => 'Careers',
            'slug' => 'careers',
            'body' => '<p>Join the team</p>',
            'seo_title' => 'Careers SEO',
        ]);

        $this->get(route('storefront.pages.show', 'about'))
            ->assertOk()
            ->assertSee('About us')
            ->assertSee('About body');

        $this->get(route('storefront.pages.show', 'careers'))
            ->assertOk()
            ->assertSee('Careers SEO')
            ->assertSee('Join the team');

        $this->get(route('storefront.pages.show', 'draft-page'))
            ->assertNotFound();
    }

    public function test_contact_page_and_system_policies_are_available(): void
    {
        $this->get(route('storefront.contact'))
            ->assertOk()
            ->assertSee('Contact');

        foreach (['privacy', 'terms', 'shipping', 'returns'] as $slug) {
            $this->get(route('storefront.pages.show', $slug))
                ->assertOk();
        }
    }

    public function test_promotional_banner_section_uses_live_banner_only(): void
    {
        app(HomepageSectionService::class)->ensureDefaults();

        $live = Banner::factory()->published()->create([
            'name' => 'Live banner',
            'title' => 'Live promo title',
            'link_url' => '/products',
        ]);
        Banner::factory()->create([
            'name' => 'Hidden banner',
            'title' => 'Hidden promo',
            'is_published' => false,
        ]);

        HomepageSection::query()->where('type', HomepageSectionType::PromotionalBanner->value)->update([
            'is_enabled' => true,
            'config' => ['banner_id' => $live->id, 'title' => null],
        ]);

        HomepageSection::query()
            ->whereIn('type', [
                HomepageSectionType::HeroBanner->value,
                HomepageSectionType::FeaturedProducts->value,
                HomepageSectionType::LatestProducts->value,
                HomepageSectionType::FeaturedCategories->value,
            ])
            ->update(['is_enabled' => false]);

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee('Live promo title')
            ->assertDontSee('Hidden promo');
    }
}
