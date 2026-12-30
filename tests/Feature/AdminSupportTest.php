<?php

namespace Tests\Feature;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Services\MgOne\VendorSupportAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminSupportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        config([
            'mgone.vendor_url' => 'https://madhumaglobal.com',
            'mgone.api_url' => 'https://madhumaglobal.com/api/v1',
        ]);
    }

    public function test_support_asks_for_a_support_account_when_the_api_is_ready(): void
    {
        Http::fake([
            'https://madhumaglobal.com/api/v1/portal/tickets' => Http::response([
                'error' => ['code' => 'unauthorized', 'message' => 'Sign in'],
            ], 401),
        ]);

        $this->actingAs($this->admin(), 'web')
            ->get(route('admin.support.index'))
            ->assertOk()
            ->assertSee('Connect support account')
            ->assertSee('Support account email')
            ->assertDontSee('Madhuma Global');
    }

    public function test_support_falls_back_to_the_website_when_mg_one_is_unavailable(): void
    {
        Http::fake([
            'https://madhumaglobal.com/api/v1/portal/tickets' => Http::response(['error' => ['message' => 'down']], 503),
        ]);

        $this->actingAs($this->admin(), 'web')
            ->get(route('admin.support.index'))
            ->assertOk()
            ->assertSee('Open my tickets')
            ->assertSee('https://madhumaglobal.com/login')
            ->assertDontSee('Support account email');
    }

    public function test_admin_can_sign_in_and_create_a_ticket(): void
    {
        Http::fake([
            'https://madhumaglobal.com/api/v1/portal/tickets' => Http::sequence()
                ->push(['error' => ['code' => 'unauthorized']], 401)
                ->push(['data' => [[
                    'id' => '01JTESTTICKET0000000000001',
                    'reference' => 'MG-TEST01',
                    'subject' => 'Checkout issue',
                    'status' => 'open',
                ]]], 200)
                ->push(['error' => ['code' => 'unauthorized']], 401)
                ->push(['data' => [
                    'id' => '01JTESTTICKET0000000000001',
                    'reference' => 'MG-TEST01',
                    'subject' => 'Checkout issue',
                    'status' => 'open',
                ]], 201),
            'https://madhumaglobal.com/api/v1/portal/login' => Http::response([
                'data' => [
                    'token' => 'mgc_test_token',
                    'user' => ['id' => '01USER', 'name' => 'Store Owner', 'email' => 'owner@example.com'],
                ],
            ], 200),
        ]);

        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->post(route('admin.support.login'), [
                'email' => 'owner@example.com',
                'password' => 'PortalPass!123',
            ])
            ->assertRedirect(route('admin.support.index'));

        $this->actingAs($admin, 'web')
            ->get(route('admin.support.index'))
            ->assertOk()
            ->assertSee('Checkout issue')
            ->assertSee('MG-TEST01')
            ->assertDontSee('Madhuma Global');

        $this->actingAs($admin, 'web')
            ->post(route('admin.support.store'), [
                'subject' => 'Checkout issue',
                'body' => 'Customers cannot complete checkout on this store.',
            ])
            ->assertRedirect(route('admin.support.show', '01JTESTTICKET0000000000001'));
    }

    public function test_support_uses_the_current_live_customer_portal_urls_when_central_is_missing(): void
    {
        config(['mgone.detect_browser_urls' => true]);

        Http::fake([
            'https://madhumaglobal.com/central' => Http::response('Not found', 404),
            'https://madhumaglobal.com/api/v1/portal/tickets' => Http::response(['error' => ['message' => 'down']], 503),
        ]);

        $this->actingAs($this->admin(), 'web')
            ->get(route('admin.support.index'))
            ->assertOk()
            ->assertSee('https://madhumaglobal.com/portal/login')
            ->assertSee('https://madhumaglobal.com/portal/tickets')
            ->assertDontSee('https://madhumaglobal.com/central/tickets');
    }

    public function test_connect_redirects_to_mg_one(): void
    {
        $response = $this->actingAs($this->admin(), 'web')
            ->post(route('admin.support.connect'));

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertIsString($location);
        $this->assertStringContainsString('https://madhumaglobal.com/central/connect?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertNotEmpty($query['state'] ?? null);
        $this->assertSame(route('admin.support.callback'), $query['return'] ?? null);
        $this->assertSame($query['state'], session(VendorSupportAccount::SESSION_STATE));
    }

    protected function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        return $user;
    }
}
