<?php

namespace Tests\Feature\Api;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Api\Contracts\ApiTokenManagerContract;
use App\Modules\Catalog\Models\Product;
use App\Modules\Customers\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_public_store_and_products_endpoints(): void
    {
        $product = Product::factory()->published()->create(['name' => 'API Lamp']);

        $this->getJson('/api/v1/store')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['name', 'currency', 'locale']]);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->getJson('/api/v1/products/'.$product->slug)
            ->assertOk()
            ->assertJsonPath('data.name', 'API Lamp');
    }

    public function test_admin_token_issue_me_and_scope_enforcement(): void
    {
        $user = User::factory()->create([
            'email' => 'api-admin@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $user->assignRole('store_owner');

        $tokenResponse = $this->postJson('/api/v1/auth/token', [
            'email' => 'api-admin@example.com',
            'password' => 'password',
            'scopes' => ['orders:read', 'store:read'],
        ])->assertCreated()
            ->assertJsonPath('success', true);

        $plain = $tokenResponse->json('data.token');
        $this->assertNotEmpty($plain);

        $this->withToken($plain)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.profile.type', 'admin')
            ->assertJsonPath('data.scopes.0', 'orders:read');

        $this->withToken($plain)
            ->getJson('/api/v1/inventory')
            ->assertForbidden()
            ->assertJsonPath('code', 'insufficient_scope');
    }

    public function test_customer_token_cannot_list_all_customers(): void
    {
        $customer = Customer::factory()->create([
            'email' => 'api-buyer@example.com',
            'password' => 'password',
        ]);

        $plain = $this->postJson('/api/v1/auth/customer/token', [
            'email' => 'api-buyer@example.com',
            'password' => 'password',
        ])->assertCreated()->json('data.token');

        $this->withToken($plain)
            ->getJson('/api/v1/customers')
            ->assertForbidden();

        $this->withToken($plain)
            ->getJson('/api/v1/customers/'.$customer->id)
            ->assertOk()
            ->assertJsonPath('data.email', 'api-buyer@example.com')
            ->assertJsonMissing(['password' => true]);
    }

    public function test_guest_cart_uses_x_cart_token(): void
    {
        $product = Product::factory()->published()->create();
        $variant = $product->variants()->firstOrFail();

        $show = $this->getJson('/api/v1/cart')->assertOk();
        $cartToken = $show->headers->get('X-Cart-Token') ?: $show->json('meta.cart_token');
        $this->assertNotEmpty($cartToken);

        $this->withHeaders(['X-Cart-Token' => $cartToken])
            ->postJson('/api/v1/cart/items', [
                'variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_invalid_token_is_rejected(): void
    {
        $this->withToken('mgv_not-a-real-token')
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'invalid_token');
    }

    public function test_token_revoke(): void
    {
        $user = User::factory()->create(['password' => 'password', 'is_active' => true]);
        $issued = app(ApiTokenManagerContract::class)->create(
            $user,
            'test',
            ['orders:read'],
        );

        $this->withToken($issued['plain_text'])
            ->deleteJson('/api/v1/auth/token')
            ->assertNoContent();

        $this->withToken($issued['plain_text'])
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }
}
