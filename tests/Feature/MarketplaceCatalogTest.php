<?php

namespace Tests\Feature;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketplaceCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        config([
            'mgone.vendor_url' => 'https://madhumaglobal.com',
            'mgone.api_url' => 'https://madhumaglobal.com/api/v1',
            'mgone.product_code' => 'mgv-commerce',
        ]);
    }

    public function test_extensions_page_lists_marketplace_apps_from_the_api(): void
    {
        Http::fake([
            'https://madhumaglobal.com/api/v1/apps*' => Http::response([
                'apps' => [[
                    'slug' => 'store-banner',
                    'name' => 'Store Banner',
                    'pricing' => 'premium',
                    'version' => '1.0.0',
                    'buy_url' => 'https://madhumaglobal.com/marketplace/store-banner',
                ]],
            ]),
        ]);

        $this->actingAs($this->admin(), 'web')
            ->get(route('admin.extensions.index'))
            ->assertOk()
            ->assertSee('Marketplace Apps')
            ->assertSee('Store Banner')
            ->assertSee('https://madhumaglobal.com/marketplace/store-banner', false);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/api/v1/apps')
                && str_contains($request->url(), 'product=mgv-commerce');
        });
    }

    public function test_themes_page_lists_marketplace_themes_from_the_api(): void
    {
        Http::fake([
            'https://madhumaglobal.com/api/v1/themes*' => Http::response([
                'themes' => [[
                    'slug' => 'aurora-store',
                    'name' => 'Aurora Store',
                    'pricing' => 'free',
                    'version' => '2.0.0',
                ]],
            ]),
        ]);

        $this->actingAs($this->admin(), 'web')
            ->get(route('admin.themes.index'))
            ->assertOk()
            ->assertSee('Marketplace themes')
            ->assertSee('Aurora Store');
    }

    public function test_extensions_page_stays_available_when_the_marketplace_is_down(): void
    {
        Http::fake([
            'https://madhumaglobal.com/api/v1/apps*' => Http::response([
                'error' => ['message' => 'down'],
            ], 503),
        ]);

        $this->actingAs($this->admin(), 'web')
            ->get(route('admin.extensions.index'))
            ->assertOk()
            ->assertSee('The marketplace is unavailable right now');
    }

    public function test_user_without_permission_cannot_install_a_marketplace_app(): void
    {
        $user = User::factory()->create();
        $user->assignRole('order_manager');

        $this->actingAs($user, 'web')
            ->post(route('admin.extensions.catalog.install', 'store-banner'))
            ->assertForbidden();
    }

    protected function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole('store_owner');

        return $admin;
    }
}
