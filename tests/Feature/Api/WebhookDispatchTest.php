<?php

namespace Tests\Feature\Api;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Support\Money;
use App\Models\User;
use App\Modules\Api\Contracts\ApiTokenManagerContract;
use App\Modules\Api\Contracts\WebhookDispatcherContract;
use App\Modules\Api\Enums\WebhookDeliveryStatus;
use App\Modules\Api\Enums\WebhookEventType;
use App\Modules\Api\Jobs\DeliverWebhookJob;
use App\Modules\Api\Models\WebhookDelivery;
use App\Modules\Api\Models\WebhookEndpoint;
use App\Modules\Api\Services\WebhookInboundGuard;
use App\Modules\Api\Support\WebhookSignature;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WebhookDispatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_product_create_queues_signed_delivery_and_dedupes_event_id(): void
    {
        Queue::fake();

        $endpoint = WebhookEndpoint::query()->create([
            'name' => 'Test Hook',
            'url' => 'https://example.test/hooks',
            'secret' => 'super-secret-webhook-key',
            'events' => ['product.created'],
            'is_active' => true,
        ]);

        $product = Product::factory()->published()->create(['name' => 'Hooked Product']);

        Queue::assertPushed(DeliverWebhookJob::class);

        $delivery = WebhookDelivery::query()->first();
        $this->assertNotNull($delivery);
        $this->assertSame($endpoint->id, $delivery->webhook_endpoint_id);
        $this->assertSame(WebhookEventType::ProductCreated->value, $delivery->event_type);
        $this->assertSame('product.created.'.$product->id, $delivery->event_id);

        app(WebhookDispatcherContract::class)->dispatch(
            WebhookEventType::ProductCreated,
            ['id' => $product->id],
            'product.created.'.$product->id,
        );

        $this->assertSame(1, WebhookDelivery::query()->count());
    }

    public function test_deliver_webhook_job_signs_and_marks_delivered(): void
    {
        Http::fake([
            'https://example.test/*' => Http::response(['ok' => true], 200),
        ]);

        $endpoint = WebhookEndpoint::query()->create([
            'name' => 'HTTP Hook',
            'url' => 'https://example.test/hooks',
            'secret' => 'signing-secret-123456',
            'events' => ['*'],
            'is_active' => true,
        ]);

        $delivery = WebhookDelivery::query()->create([
            'webhook_endpoint_id' => $endpoint->id,
            'event_type' => WebhookEventType::OrderCreated->value,
            'event_id' => 'order.created.test-1',
            'payload' => [
                'id' => 'order.created.test-1',
                'type' => 'order.created',
                'data' => ['id' => 'ord_1'],
            ],
            'status' => WebhookDeliveryStatus::Pending,
            'attempt_count' => 0,
            'max_attempts' => 3,
            'next_retry_at' => now(),
        ]);

        (new DeliverWebhookJob($delivery->id))->handle();

        $delivery->refresh();
        $this->assertSame(WebhookDeliveryStatus::Delivered, $delivery->status);
        $this->assertSame(1, $delivery->attempt_count);

        Http::assertSent(function ($request) use ($endpoint) {
            $signature = $request->header('X-MGV-Signature')[0] ?? '';
            $body = $request->body();

            return $request->url() === $endpoint->url
                && WebhookSignature::verify($body, $endpoint->plainSecret(), $signature);
        });
    }

    public function test_inbound_guard_prevents_duplicate_processing(): void
    {
        $guard = app(WebhookInboundGuard::class);
        $hash = hash('sha256', '{"a":1}');

        $this->assertTrue($guard->claimOnce('test', 'evt_1', $hash, 'order.created'));
        $this->assertFalse($guard->claimOnce('test', 'evt_1', $hash, 'order.created'));
    }

    public function test_admin_can_manage_webhook_endpoints_via_api(): void
    {
        $user = User::factory()->create(['password' => 'password', 'is_active' => true]);
        $issued = app(ApiTokenManagerContract::class)->create($user, 'hooks', ['webhooks:manage']);

        $this->withToken($issued['plain_text'])
            ->postJson('/api/v1/webhooks/endpoints', [
                'name' => 'Ops',
                'url' => 'https://hooks.example.test/mgv',
                'secret' => 'endpoint-secret-key',
                'events' => ['order.created', 'payment.success'],
            ])
            ->assertCreated()
            ->assertJsonPath('data.endpoint.name', 'Ops')
            ->assertJsonMissingPath('data.endpoint.secret');
    }

    public function test_payment_status_change_dispatches_success_event(): void
    {
        Queue::fake();

        WebhookEndpoint::query()->create([
            'name' => 'Pay',
            'url' => 'https://example.test/pay',
            'secret' => 'pay-secret-key-xxxxx',
            'events' => ['payment.success'],
            'is_active' => true,
        ]);

        $order = Order::factory()->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Pending,
            'payment_method' => PaymentMethod::Cod,
            'grand_total' => '25.0000',
        ]);

        $payment = Payment::factory()->create([
            'order_id' => $order->id,
            'status' => PaymentStatus::Pending,
            'amount' => Money::of('25.0000'),
            'refunded_amount' => Money::zero(),
        ]);

        $payment->update(['status' => PaymentStatus::Paid]);

        Queue::assertPushed(DeliverWebhookJob::class);
        $this->assertTrue(
            WebhookDelivery::query()->where('event_type', 'payment.success')->exists()
        );
    }
}
