<?php

namespace Tests\Feature\Admin;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Themes\Contracts\ThemeManagerContract;
use App\Models\User;
use App\Modules\Content\Models\ContentPage;
use App\Modules\Content\Services\ContentPageService;
use App\Services\MgOne\VendorSupportAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VendorLogoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        config([
            'mgone.vendor_url' => 'https://vendor.example',
            'mgone.api_url' => 'https://vendor.example/api/v1',
        ]);
    }

    public function test_admin_login_links_the_vendor_logo_to_the_vendor_website(): void
    {
        $response = $this->get(route('admin.login'));

        $this->assertVendorLogoReplacesName($response);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function adminPages(): array
    {
        return [
            'dashboard' => ['admin.dashboard'],
            'support' => ['admin.support.index'],
            'services' => ['admin.services.index'],
            'license' => ['admin.license.index'],
            'themes' => ['admin.themes.index'],
            'extensions' => ['admin.extensions.index'],
            'appearance' => ['admin.themes.appearance'],
        ];
    }

    #[DataProvider('adminPages')]
    public function test_admin_pages_show_the_vendor_logo_instead_of_the_vendor_name(string $routeName): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'down']], 503)]);

        $response = $this->actingAs($this->admin(), 'web')->get(route($routeName));

        $this->assertVendorLogoReplacesName($response);
    }

    public function test_themes_page_keeps_third_party_author_names(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'down']], 503)]);

        $html = $this->actingAs($this->admin(), 'web')
            ->get(route('admin.themes.index'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<dt[^>]*>Author<\/dt>\s*<dd>\s*MGV\s*<\/dd>/', $html);
        $this->assertMatchesRegularExpression('/<dt[^>]*>Author<\/dt>\s*<dd>\s*<a\s[^>]*data-vendor-logo/', $html);
    }

    public function test_ticket_replies_without_an_author_show_the_vendor_logo(): void
    {
        Http::fake([
            'https://vendor.example/api/v1/portal/tickets' => Http::response(['data' => []]),
            'https://vendor.example/api/v1/portal/tickets/01TICKET' => Http::response(['data' => [
                'id' => '01TICKET',
                'subject' => 'Checkout issue',
                'status' => 'open',
                'messages' => [
                    ['author_name' => 'Store Owner', 'body' => 'Checkout fails.'],
                    ['body' => 'We are looking into it.'],
                ],
            ]]),
        ]);

        $response = $this->actingAs($this->admin(), 'web')
            ->withSession([VendorSupportAccount::SESSION_TOKEN => 'mgc_test_token'])
            ->get(route('admin.support.show', '01TICKET'));

        $this->assertVendorLogoReplacesName($response);
        $response->assertSee('Store Owner')->assertSee('We are looking into it.');
        $this->assertSame(2, substr_count((string) $response->getContent(), 'data-vendor-logo'));
    }

    public function test_starter_theme_footer_shows_the_vendor_logo(): void
    {
        $themes = app(ThemeManagerContract::class);
        $themes->activate('starter');

        try {
            $response = $this->get(route('storefront.home'));
        } finally {
            $themes->deactivate('starter');
        }

        $this->assertVendorLogoReplacesName($response);
    }

    public function test_default_about_page_does_not_name_the_vendor(): void
    {
        $this->get(route('storefront.pages.show', 'about'))
            ->assertOk()
            ->assertSee('Tell customers about your store')
            ->assertDontSee('Madhuma Global');
    }

    public function test_migration_updates_only_the_unchanged_default_about_text(): void
    {
        app(ContentPageService::class)->ensureSystemPages();
        $migration = require app_path('Modules/Content/Database/Migrations/2026_12_29_083119_update_default_about_page_body.php');
        $previous = 'Madhuma Global Ventures builds dependable commerce experiences for growing brands.';
        $about = ContentPage::query()->where('slug', 'about')->firstOrFail();

        $about->update(['body' => '<p>'.$previous.'</p>', 'seo_description' => $previous]);
        $migration->up();

        $about->refresh();
        $this->assertSame('<p>Tell customers about your store, what you offer and why they can trust you.</p>', $about->body);
        $this->assertSame('Tell customers about your store, what you offer and why they can trust you.', $about->seo_description);

        $about->update(['body' => '<p>Our family shop.</p>', 'seo_description' => 'Our family shop.']);
        $migration->up();

        $about->refresh();
        $this->assertSame('<p>Our family shop.</p>', $about->body);
        $this->assertSame('Our family shop.', $about->seo_description);
    }

    protected function assertVendorLogoReplacesName(TestResponse $response): void
    {
        $response->assertOk()
            ->assertSee('src="'.asset('brand/mg-icon.webp').'"', false)
            ->assertDontSee('Madhuma Global');

        $this->assertMatchesRegularExpression(
            '/<a\s+href="https:\/\/vendor\.example"\s+target="_blank"[^>]*data-vendor-logo/',
            (string) $response->getContent(),
        );
    }

    protected function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        return $user;
    }
}
