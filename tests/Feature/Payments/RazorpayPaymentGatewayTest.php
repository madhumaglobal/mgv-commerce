<?php

namespace Tests\Feature\Payments;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Support\Money;
use App\Models\User;
use App\Modules\Checkout\Http\Controllers\Storefront\PaymentController;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Contracts\PaymentGatewayRegistryContract;
use App\Modules\Payments\Contracts\PaymentProcessorContract;
use App\Modules\Payments\Contracts\RazorpayClientContract;
use App\Modules\Payments\Enums\GatewayStatus;
use App\Modules\Payments\Enums\PaymentEventType;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentMode;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Gateways\RazorpayPaymentGateway;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\PaymentGatewaySettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\Support\FakeRazorpayClient;
use Tests\TestCase;

class RazorpayPaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    private FakeRazorpayClient $razorpay;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->razorpay = new FakeRazorpayClient;
        $this->app->instance(RazorpayClientContract::class, $this->razorpay);
    }

    public function test_registry_exposes_razorpay_gateway(): void
    {
        $registry = $this->app->make(PaymentGatewayRegistryContract::class);

        $this->assertTrue($registry->has('razorpay'));
        $this->assertSame('Razorpay', $registry->get('razorpay')->name());
        $this->assertContains('INR', $registry->get('razorpay')->supportedCurrencies());
        $this->assertTrue($registry->get('razorpay')->configurationSchema()->supportsWebhooks);
        $this->assertTrue($registry->get('razorpay')->configurationSchema()->supportsRefunds);
    }

    public function test_razorpay_requires_enablement_and_credentials(): void
    {
        $gateway = $this->app->make(RazorpayPaymentGateway::class);

        $this->assertSame(GatewayStatus::Disabled, $gateway->status());

        $this->app->make(PaymentGatewaySettingsService::class)->update('razorpay', [
            'is_enabled' => true,
            'mode' => PaymentMode::Test->value,
            'credentials' => [
                'key_id' => 'rzp_test_only_id',
            ],
        ]);

        $this->assertSame(GatewayStatus::Misconfigured, $gateway->status());

        $this->enableRazorpay();

        $this->assertSame(GatewayStatus::Available, $gateway->status());
    }

    public function test_initiate_creates_razorpay_order_and_keeps_secret_server_side(): void
    {
        $this->enableRazorpay();

        $order = Order::factory()->create([
            'grand_total' => Money::of('250.5000'),
            'currency' => 'INR',
            'customer_name' => 'Amit Shopper',
            'email' => 'amit@example.com',
            'phone' => '9999999999',
        ]);

        $processor = $this->app->make(PaymentProcessorContract::class);
        $payment = $processor->initiate($order, 'razorpay', idempotencyKey: 'rzp-init-1');

        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame(PaymentMethod::Razorpay, $payment->method);
        $this->assertSame(PaymentMode::Test, $payment->mode);
        $this->assertSame('order_fake_1', $payment->transaction_reference);
        $this->assertSame('order_fake_1', $payment->intent_id);
        $this->assertSame(25050, $payment->meta['amount_subunits']);
        $this->assertSame('rzp_test_key_id', $payment->meta['key_id']);
        $this->assertArrayNotHasKey('key_secret', $payment->meta);
        $this->assertArrayNotHasKey('webhook_secret', $payment->meta);
        $this->assertStringContainsString('checkout/payment/order_fake_1/razorpay', (string) $payment->meta['redirect_url']);
        $this->assertSame('rzp_test_key_id', $this->razorpay->lastCredentials['key_id'] ?? null);
        $this->assertSame('rzp_test_key_secret', $this->razorpay->lastCredentials['key_secret'] ?? null);
        $this->assertSame(25050, $this->razorpay->createdOrders[0]['amount']);
    }

    public function test_browser_verify_requires_signature_and_marks_paid_only_after_capture_fetch(): void
    {
        $this->enableRazorpay();
        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create([
            'grand_total' => Money::of('100.0000'),
            'currency' => 'INR',
        ]);
        $payment = $processor->initiate($order, 'razorpay', idempotencyKey: 'rzp-verify-1');

        $withoutSignature = $processor->verify($payment, [
            'razorpay_order_id' => $payment->transaction_reference,
            'razorpay_payment_id' => 'pay_missing_sig',
        ]);
        $this->assertFalse($withoutSignature->successful);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);

        $paymentId = $this->razorpay->nextPaymentId();
        $this->razorpay->seedPayment($paymentId, [
            'status' => 'captured',
            'amount' => 10000,
            'order_id' => $payment->transaction_reference,
        ]);

        $verified = $processor->verify($payment->fresh(), [
            'razorpay_order_id' => $payment->transaction_reference,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => 'sig_valid',
        ]);

        $this->assertTrue($verified->successful);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame($paymentId, $payment->fresh()->meta['razorpay_payment_id']);
        $this->assertSame('captured', $payment->fresh()->meta['capture_status']);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $payment->id,
            'type' => PaymentEventType::Paid->value,
        ]);
    }

    public function test_invalid_payment_signature_does_not_mark_paid(): void
    {
        $this->enableRazorpay();
        $this->razorpay->rejectPaymentSignature = true;

        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('50.0000'), 'currency' => 'INR']);
        $payment = $processor->initiate($order, 'razorpay', idempotencyKey: 'rzp-bad-sig');

        $result = $processor->verify($payment, [
            'razorpay_order_id' => $payment->transaction_reference,
            'razorpay_payment_id' => 'pay_bad',
            'razorpay_signature' => 'tampered',
        ]);

        $this->assertFalse($result->successful);
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->paid_at);
    }

    public function test_return_url_alone_does_not_mark_order_paid(): void
    {
        $this->enableRazorpay();
        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('75.0000'), 'currency' => 'INR']);
        $payment = $processor->initiate($order, 'razorpay', idempotencyKey: 'rzp-return');

        $this->withCheckoutPaymentSession($payment)
            ->get(route('storefront.checkout.payment.return', $payment->intent_id))
            ->assertRedirect(route('storefront.checkout.confirmation', $payment->order_id));

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->paid_at);
    }

    public function test_webhook_payment_captured_is_idempotent_and_signature_checked(): void
    {
        $this->enableRazorpay();
        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('120.0000'), 'currency' => 'INR']);
        $payment = $processor->initiate($order, 'razorpay', idempotencyKey: 'rzp-hook-capture');

        $body = json_encode([
            'id' => 'evt_fake_capture_1',
            'event' => 'payment.captured',
            'created_at' => time(),
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_hook_1',
                        'order_id' => $payment->transaction_reference,
                        'status' => 'captured',
                        'amount' => 12000,
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $bad = Request::create('/payments/webhooks/razorpay', 'POST', content: $body);
        $bad->headers->set('Content-Type', 'application/json');
        $bad->headers->set('X-Razorpay-Signature', 'invalid');

        $rejected = $processor->handleWebhook('razorpay', $bad);
        $this->assertFalse($rejected->handled);
        $this->assertSame(400, $rejected->httpStatus);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);

        $signature = hash_hmac('sha256', $body, 'whsec_razorpay_test');
        $good = Request::create('/payments/webhooks/razorpay', 'POST', content: $body);
        $good->headers->set('Content-Type', 'application/json');
        $good->headers->set('X-Razorpay-Signature', $signature);

        $first = $processor->handleWebhook('razorpay', $good);
        $this->assertTrue($first->handled);
        $this->assertFalse($first->duplicate);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame('pay_hook_1', $payment->fresh()->meta['razorpay_payment_id']);

        $second = $processor->handleWebhook('razorpay', $good);
        $this->assertTrue($second->handled);
        $this->assertTrue($second->duplicate);
        $this->assertDatabaseCount('payment_webhook_deliveries', 1);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $payment->id,
            'type' => PaymentEventType::WebhookDuplicate->value,
        ]);
    }

    public function test_webhook_http_endpoint_and_failed_payment_event(): void
    {
        $this->enableRazorpay();
        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('30.0000'), 'currency' => 'INR']);
        $payment = $processor->initiate($order, 'razorpay', idempotencyKey: 'rzp-hook-fail');

        $body = json_encode([
            'id' => 'evt_fake_fail_1',
            'event' => 'payment.failed',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_fail_1',
                        'order_id' => $payment->transaction_reference,
                        'status' => 'failed',
                        'error_description' => 'Payment timed out',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $body, 'whsec_razorpay_test');

        $this->call(
            'POST',
            route('payments.webhooks', 'razorpay'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
            ],
            $body
        )->assertOk()->assertJson(['handled' => true]);

        $payment->refresh();
        $this->assertSame(PaymentStatus::Failed, $payment->status);
        $this->assertSame('Payment timed out', $payment->failure_reason);
    }

    public function test_refund_initiation_and_webhook_refund_sync_are_idempotent(): void
    {
        $this->enableRazorpay();
        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('200.0000'), 'currency' => 'INR']);
        $payment = $processor->initiate($order, 'razorpay', idempotencyKey: 'rzp-refund');

        $paymentId = $this->razorpay->nextPaymentId();
        $this->razorpay->seedPayment($paymentId, [
            'status' => 'captured',
            'amount' => 20000,
            'order_id' => $payment->transaction_reference,
        ]);
        $processor->verify($payment, [
            'razorpay_order_id' => $payment->transaction_reference,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => 'sig_ok',
        ]);

        $refund = $processor->refund($payment->fresh(), '50.0000', 'Partial');
        $this->assertTrue($refund->successful);
        $this->assertSame('rfnd_fake_1', $refund->refundReference);
        $this->assertTrue(Money::equals((string) $payment->fresh()->refunded_amount, '50.0000'));
        $this->assertSame($paymentId, $this->razorpay->refundCalls[0]['payment_id']);

        $body = json_encode([
            'id' => 'evt_fake_refund_1',
            'event' => 'refund.processed',
            'payload' => [
                'refund' => [
                    'entity' => [
                        'id' => 'rfnd_webhook_extra',
                        'payment_id' => $paymentId,
                        'amount' => 2500,
                        'status' => 'processed',
                        'notes' => [
                            'razorpay_order_id' => $payment->transaction_reference,
                        ],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $body, 'whsec_razorpay_test');

        $request = Request::create('/payments/webhooks/razorpay', 'POST', content: $body);
        $request->headers->set('Content-Type', 'application/json');
        $request->headers->set('X-Razorpay-Signature', $signature);

        $processor->handleWebhook('razorpay', $request);
        $this->assertTrue(Money::equals((string) $payment->fresh()->refunded_amount, '75.0000'));

        $processor->handleWebhook('razorpay', $request);
        $this->assertTrue(Money::equals((string) $payment->fresh()->refunded_amount, '75.0000'));
        $this->assertContains('rfnd_webhook_extra', $payment->fresh()->meta['synced_refund_ids']);
    }

    public function test_late_failed_webhook_does_not_regress_paid_payment(): void
    {
        $this->enableRazorpay();
        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('40.0000'), 'currency' => 'INR']);
        $payment = $processor->initiate($order, 'razorpay', idempotencyKey: 'rzp-no-regress');

        $bodyPaid = json_encode([
            'id' => 'evt_paid_first',
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_ok',
                        'order_id' => $payment->transaction_reference,
                        'status' => 'captured',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
        $sigPaid = hash_hmac('sha256', $bodyPaid, 'whsec_razorpay_test');
        $paidRequest = Request::create('/payments/webhooks/razorpay', 'POST', content: $bodyPaid);
        $paidRequest->headers->set('X-Razorpay-Signature', $sigPaid);
        $processor->handleWebhook('razorpay', $paidRequest);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);

        $bodyFail = json_encode([
            'id' => 'evt_fail_late',
            'event' => 'payment.failed',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_ok',
                        'order_id' => $payment->transaction_reference,
                        'status' => 'failed',
                        'error_description' => 'Late failure',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
        $sigFail = hash_hmac('sha256', $bodyFail, 'whsec_razorpay_test');
        $failRequest = Request::create('/payments/webhooks/razorpay', 'POST', content: $bodyFail);
        $failRequest->headers->set('X-Razorpay-Signature', $sigFail);
        $processor->handleWebhook('razorpay', $failRequest);

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);
    }

    public function test_admin_masks_razorpay_secrets_and_checkout_page_exposes_key_id_only(): void
    {
        $this->enableRazorpay();
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $this->actingAs($user, 'web')
            ->get(route('admin.payments.gateways.edit', 'razorpay'))
            ->assertOk()
            ->assertDontSee('rzp_test_key_secret')
            ->assertDontSee('whsec_razorpay_test')
            ->assertSee('••••••••');

        $processor = $this->app->make(PaymentProcessorContract::class);
        $order = Order::factory()->create(['grand_total' => Money::of('10.0000'), 'currency' => 'INR']);
        $payment = $processor->initiate($order, 'razorpay', idempotencyKey: 'rzp-ui');

        $this->withCheckoutPaymentSession($payment)
            ->get(route('storefront.checkout.payment.razorpay', $payment->intent_id))
            ->assertOk()
            ->assertSee('rzp_test_key_id')
            ->assertDontSee('rzp_test_key_secret')
            ->assertDontSee('whsec_razorpay_test');
    }

    private function withCheckoutPaymentSession(Payment $payment): self
    {
        return $this->withSession([
            'mgv.checkout.recent_orders' => [$payment->order_id],
            PaymentController::SESSION_PAYMENT_INTENTS_KEY => [$payment->intent_id],
        ]);
    }

    public function test_live_mode_is_persisted_separately_from_test(): void
    {
        $settings = $this->app->make(PaymentGatewaySettingsService::class);
        $settings->update('razorpay', [
            'is_enabled' => true,
            'mode' => PaymentMode::Live->value,
            'credentials' => [
                'key_id' => 'rzp_live_key_id',
                'key_secret' => 'rzp_live_key_secret',
                'webhook_secret' => 'whsec_live',
            ],
        ]);

        $setting = $settings->for('razorpay');
        $this->assertSame(PaymentMode::Live, $setting->mode);
        $this->assertSame('rzp_live_key_id', $setting->decryptedCredentials()['key_id']);
        $this->assertSame(GatewayStatus::Available, $this->app->make(RazorpayPaymentGateway::class)->status());
    }

    /**
     * @param  array<string, string>  $credentials
     */
    private function enableRazorpay(array $credentials = []): void
    {
        $this->app->make(PaymentGatewaySettingsService::class)->update('razorpay', [
            'is_enabled' => true,
            'mode' => PaymentMode::Test->value,
            'credentials' => array_merge([
                'key_id' => 'rzp_test_key_id',
                'key_secret' => 'rzp_test_key_secret',
                'webhook_secret' => 'whsec_razorpay_test',
            ], $credentials),
        ]);
    }
}
