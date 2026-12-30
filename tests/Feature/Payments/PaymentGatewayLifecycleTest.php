<?php

namespace Tests\Feature\Payments;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Support\Money;
use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Contracts\PaymentGatewayRegistryContract;
use App\Modules\Payments\Contracts\PaymentProcessorContract;
use App\Modules\Payments\Enums\GatewayStatus;
use App\Modules\Payments\Enums\PaymentEventType;
use App\Modules\Payments\Enums\PaymentMode;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Exceptions\PaymentProcessingException;
use App\Modules\Payments\Gateways\TestPaymentGateway;
use App\Modules\Payments\Models\PaymentEvent;
use App\Modules\Payments\Services\PaymentGatewaySettingsService;
use App\Modules\Payments\Support\SecretRedactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class PaymentGatewayLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_registry_exposes_registered_gateways_including_test(): void
    {
        $registry = $this->app->make(PaymentGatewayRegistryContract::class);

        $this->assertTrue($registry->has('test'));
        $this->assertTrue($registry->has('cod'));
        $this->assertTrue($registry->has('simulated'));
        $this->assertTrue($registry->has('razorpay'));
        $this->assertTrue($registry->has('stripe'));
        $this->assertSame('Test Gateway', $registry->get('test')->name());
        $this->assertSame('Razorpay', $registry->get('razorpay')->name());
        $this->assertSame('Stripe', $registry->get('stripe')->name());
        $this->assertContains('USD', $registry->get('test')->supportedCurrencies());
        $this->assertNotEmpty($registry->get('test')->configurationSchema()->fields);
    }

    public function test_test_gateway_requires_enablement_and_credentials(): void
    {
        $gateway = $this->app->make(TestPaymentGateway::class);

        $this->assertSame(GatewayStatus::Disabled, $gateway->status());

        $this->enableTestGateway();

        $this->assertSame(GatewayStatus::Available, $gateway->status());
        $this->assertTrue($this->app->make(PaymentGatewayRegistryContract::class)->enabled()->has('test'));
    }

    public function test_payment_lifecycle_initiate_verify_refund_with_history_and_idempotency(): void
    {
        $this->enableTestGateway();

        $order = Order::factory()->create([
            'grand_total' => Money::of('42.5000'),
            'currency' => 'USD',
        ]);

        /** @var PaymentProcessorContract $processor */
        $processor = $this->app->make(PaymentProcessorContract::class);

        $first = $processor->initiate($order, 'test', idempotencyKey: 'idem-lifecycle-1');
        $duplicate = $processor->initiate($order, 'test', idempotencyKey: 'idem-lifecycle-1');

        $this->assertSame($first->id, $duplicate->id);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(PaymentStatus::Pending, $first->status);
        $this->assertSame(PaymentMode::Test, $first->mode);
        $this->assertSame('test', $first->gateway);
        $this->assertNotNull($first->transaction_reference);
        $this->assertSame('idem-lifecycle-1', $first->idempotency_key);

        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $first->id,
            'type' => PaymentEventType::Initiated->value,
        ]);

        $verified = $processor->verify($first, ['outcome' => 'paid']);
        $this->assertTrue($verified->successful);
        $this->assertSame(PaymentStatus::Paid, $first->fresh()->status);
        $this->assertNotNull($first->fresh()->paid_at);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $first->id,
            'type' => PaymentEventType::Paid->value,
        ]);

        $refund = $processor->refund($first, '10.0000', 'Partial refund');
        $this->assertTrue($refund->successful);
        $this->assertTrue(Money::equals((string) $first->fresh()->refunded_amount, '10.0000'));
        $this->assertNotNull($first->fresh()->refund_reference);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $first->id,
            'type' => PaymentEventType::Refunded->value,
        ]);

        $history = PaymentEvent::query()->where('payment_id', $first->id)->orderBy('created_at')->get();
        $this->assertGreaterThanOrEqual(3, $history->count());
    }

    public function test_failed_and_cancelled_verification_paths(): void
    {
        $this->enableTestGateway();
        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('20.0000')]);

        $payment = $processor->initiate($order, 'test', idempotencyKey: 'fail-1');
        $processor->verify($payment, ['outcome' => 'failed', 'reason' => 'Insufficient funds']);

        $payment->refresh();
        $this->assertSame(PaymentStatus::Failed, $payment->status);
        $this->assertSame('Insufficient funds', $payment->failure_reason);
        $this->assertNotNull($payment->failed_at);

        $other = $processor->initiate($order, 'test', idempotencyKey: 'cancel-1');
        $processor->markCancelled($other, 'Shopper abandoned');
        $this->assertSame(PaymentStatus::Cancelled, $other->fresh()->status);
    }

    public function test_webhook_signature_verification_and_duplicate_protection(): void
    {
        $this->enableTestGateway([
            'webhook_secret' => 'whsec_test_123',
        ]);

        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('15.0000')]);
        $payment = $processor->initiate($order, 'test', idempotencyKey: 'hook-1');

        $payload = json_encode([
            'delivery_id' => 'deliv_001',
            'event' => 'payment.paid',
            'transaction_reference' => $payment->transaction_reference,
            'status' => PaymentStatus::Paid->value,
        ], JSON_THROW_ON_ERROR);

        $bad = Request::create('/payments/webhooks/test', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_TEST_SIGNATURE' => 'invalid',
        ], $payload);
        $bad->headers->set('Content-Type', 'application/json');

        $rejected = $processor->handleWebhook('test', $bad);
        $this->assertFalse($rejected->handled);
        $this->assertSame(400, $rejected->httpStatus);

        $signature = hash_hmac('sha256', $payload, 'whsec_test_123');
        $good = Request::create('/payments/webhooks/test', 'POST', content: $payload);
        $good->headers->set('Content-Type', 'application/json');
        $good->headers->set('X-Test-Signature', $signature);

        // Re-decode body into request bag for handleWebhook reading $request->all()
        $good->merge(json_decode($payload, true, 512, JSON_THROW_ON_ERROR));

        $first = $processor->handleWebhook('test', $good);
        $this->assertTrue($first->handled);
        $this->assertFalse($first->duplicate);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertDatabaseCount('payment_webhook_deliveries', 1);

        $second = $processor->handleWebhook('test', $good);
        $this->assertTrue($second->handled);
        $this->assertTrue($second->duplicate);
        $this->assertDatabaseCount('payment_webhook_deliveries', 1);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $payment->id,
            'type' => PaymentEventType::WebhookDuplicate->value,
        ]);
    }

    public function test_webhook_http_endpoint_processes_through_processor(): void
    {
        $this->enableTestGateway(['webhook_secret' => 'whsec_http']);

        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('9.0000')]);
        $payment = $processor->initiate($order, 'test', idempotencyKey: 'http-hook');

        $payload = [
            'delivery_id' => 'deliv_http_1',
            'event' => 'payment.paid',
            'transaction_reference' => $payment->transaction_reference,
            'status' => 'paid',
        ];
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $body, 'whsec_http');

        $this->call(
            'POST',
            route('payments.webhooks', 'test'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_TEST_SIGNATURE' => $signature,
            ],
            $body
        )->assertOk()->assertJson(['handled' => true, 'duplicate' => false]);

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_admin_can_enable_gateway_and_credentials_stay_masked(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $this->actingAs($user, 'web')
            ->get(route('admin.payments.gateways.index'))
            ->assertOk()
            ->assertSee('Test Gateway');

        $this->actingAs($user, 'web')
            ->put(route('admin.payments.gateways.update', 'test'), [
                'is_enabled' => '1',
                'mode' => PaymentMode::Test->value,
                'credentials' => [
                    'publishable_key' => 'pk_test_visible',
                    'secret_key' => 'sk_test_super_secret',
                    'webhook_secret' => 'whsec_super_secret',
                ],
            ])
            ->assertRedirect(route('admin.payments.gateways.edit', 'test'));

        $settings = $this->app->make(PaymentGatewaySettingsService::class);
        $setting = $settings->for('test');
        $this->assertTrue($setting->is_enabled);
        $this->assertSame('sk_test_super_secret', $setting->decryptedCredentials()['secret_key']);

        $masked = $setting->maskedCredentials(['secret_key', 'webhook_secret']);
        $this->assertSame('••••••••', $masked['secret_key']);
        $this->assertSame('pk_test_visible', $masked['publishable_key']);

        $this->actingAs($user, 'web')
            ->get(route('admin.payments.gateways.edit', 'test'))
            ->assertOk()
            ->assertDontSee('sk_test_super_secret')
            ->assertSee('••••••••');
    }

    public function test_secret_redactor_strips_sensitive_keys_from_logs(): void
    {
        Log::spy();

        $this->enableTestGateway(['secret_key' => 'sk_should_not_appear']);
        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('5.0000')]);
        $processor->initiate($order, 'test', idempotencyKey: 'log-1');

        $redacted = SecretRedactor::redact([
            'secret_key' => 'sk_should_not_appear',
            'amount' => '5.0000',
            'nested' => ['webhook_secret' => 'whsec_x'],
        ]);

        $this->assertSame('[redacted]', $redacted['secret_key']);
        $this->assertSame('5.0000', $redacted['amount']);
        $this->assertSame('[redacted]', $redacted['nested']['webhook_secret']);
    }

    public function test_disabled_gateway_cannot_initiate(): void
    {
        $this->expectException(PaymentProcessingException::class);

        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('5.0000')]);
        $processor->initiate($order, 'test', idempotencyKey: 'disabled-1');
    }

    /**
     * @param  array<string, string>  $credentials
     */
    private function enableTestGateway(array $credentials = []): void
    {
        $this->app->make(PaymentGatewaySettingsService::class)->update('test', [
            'is_enabled' => true,
            'mode' => PaymentMode::Test->value,
            'credentials' => array_merge([
                'publishable_key' => 'pk_test_demo',
                'secret_key' => 'sk_test_demo',
                'webhook_secret' => 'whsec_demo',
            ], $credentials),
        ]);
    }
}
