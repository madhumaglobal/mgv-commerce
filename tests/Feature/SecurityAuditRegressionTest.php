<?php

namespace Tests\Feature;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Extensions\Contracts\ExtensionManagerContract;
use App\Core\Support\Money;
use App\Models\User;
use App\Modules\Api\Contracts\ApiTokenManagerContract;
use App\Modules\Catalog\Models\Product;
use App\Modules\Customers\Models\Customer;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Gateways\SimulatedCardGateway;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_customer_token_cannot_request_admin_scopes(): void
    {
        $customer = Customer::factory()->create([
            'email' => 'scope-buyer@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/auth/customer/token', [
            'email' => 'scope-buyer@example.com',
            'password' => 'password',
            'scopes' => ['webhooks:manage', 'inventory:read', '*'],
        ])
            ->assertForbidden()
            ->assertJsonPath('code', 'insufficient_scope');
    }

    public function test_customer_cannot_manage_webhooks_even_with_forged_scope_token(): void
    {
        $customer = Customer::factory()->create(['is_active' => true]);
        $issued = app(ApiTokenManagerContract::class)->create(
            $customer,
            'forged',
            ['webhooks:manage'],
        );

        $this->withToken($issued['plain_text'])
            ->postJson('/api/v1/webhooks/endpoints', [
                'name' => 'Evil',
                'url' => 'https://evil.example.test/hook',
                'secret' => 'forged-secret-key-here',
                'events' => ['order.created'],
            ])
            ->assertForbidden();
    }

    public function test_limited_admin_cannot_issue_wildcard_api_scope(): void
    {
        $user = User::factory()->create([
            'email' => 'ops@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $user->assignRole('store_manager');

        $this->postJson('/api/v1/auth/token', [
            'email' => 'ops@example.com',
            'password' => 'password',
            'scopes' => ['*'],
        ])
            ->assertForbidden()
            ->assertJsonPath('code', 'insufficient_privilege');
    }

    public function test_admin_token_scopes_are_filtered_by_permissions(): void
    {
        $user = User::factory()->create([
            'email' => 'catalog-only@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $user->assignRole('product_manager');

        $response = $this->postJson('/api/v1/auth/token', [
            'email' => 'catalog-only@example.com',
            'password' => 'password',
            'scopes' => ['catalog:read', 'orders:write', 'webhooks:manage'],
        ])->assertCreated();

        $scopes = $response->json('data.abilities');
        $this->assertContains('catalog:read', $scopes);
        $this->assertNotContains('orders:write', $scopes);
        $this->assertNotContains('webhooks:manage', $scopes);
    }

    public function test_payment_confirm_requires_checkout_session_binding(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
            'payment_method' => PaymentMethod::Card,
            'grand_total' => Money::of('10.0000'),
        ]);

        $payment = Payment::factory()->create([
            'order_id' => $order->id,
            'status' => PaymentStatus::Pending,
            'method' => PaymentMethod::Card,
            'gateway' => SimulatedCardGateway::IDENTIFIER,
            'intent_id' => 'intent_unbound_'.uniqid(),
            'amount' => Money::of('10.0000'),
        ]);

        $this->post(route('storefront.checkout.payment.confirm', $payment->intent_id))
            ->assertNotFound();

        $payment->refresh();
        $this->assertSame(PaymentStatus::Pending, $payment->status);
    }

    public function test_json_ld_escapes_script_breakout_in_product_name(): void
    {
        $product = Product::factory()->published()->create([
            'name' => 'Lamp</script><script>alert(1)</script>',
            'seo_title' => null,
            'seo_description' => null,
            'short_description' => 'Safe desc',
        ]);

        $html = $this->get(route('storefront.products.show', $product->slug))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('application/ld+json', $html);
        $this->assertStringNotContainsString('</script><script>', $html);
        $this->assertStringContainsString('\u003C/script\u003E', $html);
    }

    public function test_extension_svg_assets_are_not_served(): void
    {
        $svgPath = base_path('extensions/mgv/hello-utility/resources/assets/probe.svg');
        @mkdir(dirname($svgPath), 0775, true);
        file_put_contents($svgPath, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        try {
            app(ExtensionManagerContract::class)
                ->activate('mgv/hello-utility');

            $this->get(route('extensions.assets', [
                'vendor' => 'mgv',
                'package' => 'hello-utility',
                'path' => 'resources/assets/probe.svg',
            ]))->assertNotFound();
        } finally {
            @unlink($svgPath);
        }
    }
}
