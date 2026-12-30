<?php

namespace Tests\Feature\Payments;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Support\Money;
use App\Models\User;
use App\Modules\Checkout\Http\Controllers\Storefront\PaymentController;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Contracts\PaymentGatewayRegistryContract;
use App\Modules\Payments\Contracts\PaymentProcessorContract;
use App\Modules\Payments\Contracts\StripeClientContract;
use App\Modules\Payments\Enums\GatewayStatus;
use App\Modules\Payments\Enums\PaymentEventType;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentMode;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Gateways\StripePaymentGateway;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\PaymentGatewaySettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\Support\FakeStripeClient;
use Tests\TestCase;

class StripePaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    private FakeStripeClient $stripe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->stripe = new FakeStripeClient;
        $this->app->instance(StripeClientContract::class, $this->stripe);
    }

    public function test_registry_exposes_stripe_gateway(): void
    {
        $registry = $this->app->make(PaymentGatewayRegistryContract::class);

        $this->assertTrue($registry->has('stripe'));
        $this->assertSame('Stripe', $registry->get('stripe')->name());
        $this->assertTrue($registry->get('stripe')->configurationSchema()->supportsWebhooks);
        $this->assertTrue($registry->get('stripe')->configurationSchema()->supportsRefunds);
    }

    public function test_stripe_requires_enablement_and_credentials(): void
    {
        $gateway = $this->app->make(StripePaymentGateway::class);
        $this->assertSame(GatewayStatus::Disabled, $gateway->status());

        $this->app->make(PaymentGatewaySettingsService::class)->update('stripe', [
            'is_enabled' => true,
            'mode' => PaymentMode::Test->value,
            'credentials' => ['publishable_key' => 'pk_test_only'],
        ]);
        $this->assertSame(GatewayStatus::Misconfigured, $gateway->status());

        $this->enableStripe();
        $this->assertSame(GatewayStatus::Available, $gateway->status());
    }

    public function test_initiate_creates_payment_intent_without_exposing_secret_key(): void
    {
        $this->enableStripe();
        $order = Order::factory()->create([
            'grand_total' => Money::of('80.2500'),
            'currency' => 'USD',
        ]);

        $payment = $this->app->make(PaymentProcessorContract::class)
            ->initiate($order, 'stripe', idempotencyKey: 'stripe-init-1');

        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame(PaymentMethod::Stripe, $payment->method);
        $this->assertSame(PaymentMode::Test, $payment->mode);
        $this->assertSame('pi_fake_1', $payment->transaction_reference);
        $this->assertSame('pk_test_stripe', $payment->meta['publishable_key']);
        $this->assertSame('pi_fake_1_secret_fake', $payment->meta['stripe_client_secret']);
        $this->assertArrayNotHasKey('secret_key', $payment->meta);
        $this->assertArrayNotHasKey('webhook_secret', $payment->meta);
        $this->assertSame(8025, $this->stripe->createdIntents[0]['amount']);
        $this->assertSame('sk_test_stripe', $this->stripe->lastCredentials['secret_key'] ?? null);
    }

    public function test_verify_marks_paid_only_after_payment_intent_retrieve_succeeds(): void
    {
        $this->enableStripe();
        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('40.0000'), 'currency' => 'USD']);
        $payment = $processor->initiate($order, 'stripe', idempotencyKey: 'stripe-verify-1');

        $pending = $processor->verify($payment, [
            'payment_intent_id' => $payment->transaction_reference,
            'server_confirm' => true,
        ]);
        $this->assertFalse($pending->successful);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);

        $this->stripe->seedPaymentIntent($payment->transaction_reference, [
            'status' => 'succeeded',
            'amount' => 4000,
        ]);

        $verified = $processor->verify($payment->fresh(), [
            'payment_intent_id' => $payment->transaction_reference,
            'server_confirm' => true,
        ]);
        $this->assertTrue($verified->successful);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $payment->id,
            'type' => PaymentEventType::Paid->value,
        ]);
    }

    public function test_return_url_alone_does_not_mark_paid(): void
    {
        $this->enableStripe();
        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('25.0000'), 'currency' => 'USD']);
        $payment = $processor->initiate($order, 'stripe', idempotencyKey: 'stripe-return');

        $this->withCheckoutPaymentSession($payment)
            ->get(route('storefront.checkout.payment.return', $payment->intent_id))
            ->assertRedirect(route('storefront.checkout.confirmation', $payment->order_id));

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->paid_at);
    }

    public function test_webhook_succeeded_is_idempotent_and_signature_checked(): void
    {
        $this->enableStripe();
        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('55.0000'), 'currency' => 'USD']);
        $payment = $processor->initiate($order, 'stripe', idempotencyKey: 'stripe-hook');

        $body = json_encode([
            'id' => 'evt_fake_1',
            'type' => 'payment_intent.succeeded',
            'data' => [
                'object' => [
                    'id' => $payment->transaction_reference,
                    'object' => 'payment_intent',
                    'status' => 'succeeded',
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $bad = Request::create('/payments/webhooks/stripe', 'POST', content: $body);
        $bad->headers->set('Stripe-Signature', 'invalid');
        $rejected = $processor->handleWebhook('stripe', $bad);
        $this->assertFalse($rejected->handled);
        $this->assertSame(400, $rejected->httpStatus);

        $signature = hash_hmac('sha256', $body, 'whsec_stripe_test');
        $good = Request::create('/payments/webhooks/stripe', 'POST', content: $body);
        $good->headers->set('Stripe-Signature', $signature);

        $first = $processor->handleWebhook('stripe', $good);
        $this->assertTrue($first->handled);
        $this->assertFalse($first->duplicate);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);

        $second = $processor->handleWebhook('stripe', $good);
        $this->assertTrue($second->duplicate);
        $this->assertDatabaseCount('payment_webhook_deliveries', 1);
    }

    public function test_webhook_http_endpoint_and_failed_event(): void
    {
        $this->enableStripe();
        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('18.0000'), 'currency' => 'USD']);
        $payment = $processor->initiate($order, 'stripe', idempotencyKey: 'stripe-fail-hook');

        $body = json_encode([
            'id' => 'evt_fail_1',
            'type' => 'payment_intent.payment_failed',
            'data' => [
                'object' => [
                    'id' => $payment->transaction_reference,
                    'status' => 'requires_payment_method',
                    'last_payment_error' => ['message' => 'Card declined'],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $body, 'whsec_stripe_test');

        $this->call(
            'POST',
            route('payments.webhooks', 'stripe'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => $signature,
            ],
            $body
        )->assertOk()->assertJson(['handled' => true]);

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame('Card declined', $payment->fresh()->failure_reason);
    }

    public function test_refund_and_refund_webhook_sync(): void
    {
        $this->enableStripe();
        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('100.0000'), 'currency' => 'USD']);
        $payment = $processor->initiate($order, 'stripe', idempotencyKey: 'stripe-refund');

        $this->stripe->seedPaymentIntent($payment->transaction_reference, [
            'status' => 'succeeded',
            'amount' => 10000,
        ]);
        $processor->verify($payment, [
            'payment_intent_id' => $payment->transaction_reference,
            'server_confirm' => true,
        ]);

        $refund = $processor->refund($payment->fresh(), '30.0000', 'Partial');
        $this->assertTrue($refund->successful);
        $this->assertSame('re_fake_1', $refund->refundReference);
        $this->assertTrue(Money::equals((string) $payment->fresh()->refunded_amount, '30.0000'));

        $body = json_encode([
            'id' => 'evt_refund_1',
            'type' => 'refund.created',
            'data' => [
                'object' => [
                    'id' => 're_webhook_extra',
                    'payment_intent' => $payment->transaction_reference,
                    'amount' => 1500,
                    'status' => 'succeeded',
                ],
            ],
        ], JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $body, 'whsec_stripe_test');
        $request = Request::create('/payments/webhooks/stripe', 'POST', content: $body);
        $request->headers->set('Stripe-Signature', $signature);

        $processor->handleWebhook('stripe', $request);
        $this->assertTrue(Money::equals((string) $payment->fresh()->refunded_amount, '45.0000'));

        $processor->handleWebhook('stripe', $request);
        $this->assertTrue(Money::equals((string) $payment->fresh()->refunded_amount, '45.0000'));
    }

    public function test_admin_masks_stripe_secrets_and_checkout_exposes_publishable_key_only(): void
    {
        $this->enableStripe();
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $this->actingAs($user, 'web')
            ->get(route('admin.payments.gateways.edit', 'stripe'))
            ->assertOk()
            ->assertDontSee('sk_test_stripe')
            ->assertDontSee('whsec_stripe_test')
            ->assertSee('••••••••');

        $payment = $this->app->make(PaymentProcessorContract::class)->initiate(
            Order::factory()->create(['grand_total' => Money::of('12.0000'), 'currency' => 'USD']),
            'stripe',
            idempotencyKey: 'stripe-ui'
        );

        $this->withCheckoutPaymentSession($payment)
            ->get(route('storefront.checkout.payment.stripe', $payment->intent_id))
            ->assertOk()
            ->assertSee('pk_test_stripe')
            ->assertDontSee('sk_test_stripe')
            ->assertDontSee('whsec_stripe_test');
    }

    private function withCheckoutPaymentSession(Payment $payment): self
    {
        return $this->withSession([
            'mgv.checkout.recent_orders' => [$payment->order_id],
            PaymentController::SESSION_PAYMENT_INTENTS_KEY => [$payment->intent_id],
        ]);
    }

    public function test_live_mode_persists(): void
    {
        $settings = $this->app->make(PaymentGatewaySettingsService::class);
        $settings->update('stripe', [
            'is_enabled' => true,
            'mode' => PaymentMode::Live->value,
            'credentials' => [
                'publishable_key' => 'pk_live_x',
                'secret_key' => 'sk_live_x',
                'webhook_secret' => 'whsec_live',
            ],
        ]);

        $this->assertSame(PaymentMode::Live, $settings->for('stripe')->mode);
        $this->assertSame(GatewayStatus::Available, $this->app->make(StripePaymentGateway::class)->status());
    }

    /**
     * @param  array<string, string>  $credentials
     */
    private function enableStripe(array $credentials = []): void
    {
        $this->app->make(PaymentGatewaySettingsService::class)->update('stripe', [
            'is_enabled' => true,
            'mode' => PaymentMode::Test->value,
            'credentials' => array_merge([
                'publishable_key' => 'pk_test_stripe',
                'secret_key' => 'sk_test_stripe',
                'webhook_secret' => 'whsec_stripe_test',
            ], $credentials),
        ]);
    }
}
