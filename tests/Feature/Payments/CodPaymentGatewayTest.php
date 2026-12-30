<?php

namespace Tests\Feature\Payments;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Support\Money;
use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Contracts\PaymentGatewayRegistryContract;
use App\Modules\Payments\Contracts\PaymentOrchestratorContract;
use App\Modules\Payments\Contracts\PaymentProcessorContract;
use App\Modules\Payments\Data\PaymentInitiationRequest;
use App\Modules\Payments\Enums\GatewayStatus;
use App\Modules\Payments\Enums\PaymentEventType;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentMode;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Gateways\CodPaymentGateway;
use App\Modules\Payments\Models\CodSettlement;
use App\Modules\Payments\Services\CodCollectionService;
use App\Modules\Payments\Services\PaymentGatewaySettingsService;
use App\Modules\Shipping\Models\ShippingZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CodPaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->enableCod();
    }

    public function test_registry_exposes_cod_and_enable_disable(): void
    {
        $registry = $this->app->make(PaymentGatewayRegistryContract::class);
        $this->assertTrue($registry->has('cod'));
        $this->assertSame('Cash on Delivery', $registry->get('cod')->name());

        $settings = $this->app->make(PaymentGatewaySettingsService::class);
        $settings->update('cod', ['is_enabled' => false, 'mode' => PaymentMode::Test->value]);
        $this->assertSame(GatewayStatus::Disabled, $this->app->make(CodPaymentGateway::class)->status());
    }

    public function test_max_order_amount_blocks_initiation_and_availability(): void
    {
        $this->configureCod(['max_order_amount' => '100.0000']);
        $gateway = $this->app->make(CodPaymentGateway::class);

        $this->assertTrue($gateway->isAvailableFor(['amount' => '50.0000']));
        $this->assertFalse($gateway->isAvailableFor(['amount' => '150.0000']));

        $order = Order::factory()->create([
            'grand_total' => Money::of('150.0000'),
            'currency' => 'USD',
            'shipping_snapshot' => ['zone_id' => 'zone_any'],
        ]);

        $payment = $this->app->make(PaymentProcessorContract::class)
            ->initiate($order, 'cod', idempotencyKey: 'cod-max');
        $this->assertSame(PaymentStatus::Failed, $payment->status);
        $this->assertStringContainsString('limited to orders', (string) $payment->failure_reason);
    }

    public function test_shipping_zone_restriction(): void
    {
        $allowed = ShippingZone::factory()->create();
        $other = ShippingZone::factory()->create();
        $this->configureCod(['allowed_shipping_zone_ids' => $allowed->id]);

        $gateway = $this->app->make(CodPaymentGateway::class);
        $this->assertTrue($gateway->isAvailableFor([
            'amount' => '20.0000',
            'shipping_zone_id' => $allowed->id,
        ]));
        $this->assertFalse($gateway->isAvailableFor([
            'amount' => '20.0000',
            'shipping_zone_id' => $other->id,
        ]));

        $blocked = Order::factory()->create([
            'grand_total' => Money::of('20.0000'),
            'shipping_snapshot' => ['zone_id' => $other->id],
        ]);

        $result = $gateway->initiate(new PaymentInitiationRequest(
            order: $blocked,
            amount: (string) $blocked->grand_total,
            currency: (string) $blocked->currency,
            mode: PaymentMode::Test,
            idempotencyKey: 'cod-zone',
            credentials: [],
        ));
        $this->assertFalse($result->successful);

        $allowedOrder = Order::factory()->create([
            'grand_total' => Money::of('20.0000'),
            'shipping_snapshot' => ['zone_id' => $allowed->id],
        ]);
        $payment = $this->app->make(PaymentProcessorContract::class)
            ->initiate($allowedOrder, 'cod', idempotencyKey: 'cod-zone-ok');
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame(CodPaymentGateway::COD_STATUS_AWAITING, $payment->meta['cod_status']);
    }

    public function test_cod_collection_and_settlement_tracking(): void
    {
        $order = Order::factory()->create([
            'grand_total' => Money::of('60.0000'),
            'payment_method' => PaymentMethod::Cod,
            'payment_status' => PaymentStatus::Pending,
            'shipping_snapshot' => [],
        ]);
        $payment = $this->app->make(PaymentProcessorContract::class)
            ->initiate($order, 'cod', idempotencyKey: 'cod-collect');

        $user = User::factory()->create();
        $collections = $this->app->make(CodCollectionService::class);

        $collected = $collections->collect($payment, $user->id, 'Doorstep cash');
        $this->assertSame(PaymentStatus::Paid, $collected->status);
        $this->assertSame(CodPaymentGateway::COD_STATUS_COLLECTED, $collected->meta['cod_status']);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertDatabaseHas('cod_settlements', [
            'payment_id' => $payment->id,
            'type' => CodSettlement::TYPE_COLLECTED,
        ]);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $payment->id,
            'type' => PaymentEventType::Collected->value,
        ]);

        $settlement = $collections->settle($collected, $user->id, 'Banked', '60.0000');
        $this->assertSame(CodSettlement::TYPE_SETTLED, $settlement->type);
        $this->assertSame(CodPaymentGateway::COD_STATUS_SETTLED, $payment->fresh()->meta['cod_status']);

        $again = $collections->settle($payment->fresh(), $user->id);
        $this->assertSame($settlement->id, $again->id);
        $this->assertDatabaseCount('cod_settlements', 2);
    }

    public function test_admin_can_collect_via_http(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        $order = Order::factory()->create([
            'grand_total' => Money::of('15.0000'),
            'shipping_snapshot' => [],
        ]);
        $payment = $this->app->make(PaymentProcessorContract::class)
            ->initiate($order, 'cod', idempotencyKey: 'cod-http');

        $this->actingAs($user, 'web')
            ->get(route('admin.payments.cod.index'))
            ->assertOk()
            ->assertSee($order->number);

        $this->actingAs($user, 'web')
            ->post(route('admin.payments.cod.collect', $payment))
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);

        $this->actingAs($user, 'web')
            ->post(route('admin.payments.cod.settle', $payment->fresh()))
            ->assertRedirect();

        $this->assertSame(CodPaymentGateway::COD_STATUS_SETTLED, $payment->fresh()->meta['cod_status']);
    }

    public function test_orchestrator_hides_cod_when_over_max_amount(): void
    {
        $this->configureCod(['max_order_amount' => '10.0000']);
        $methods = $this->app->make(PaymentOrchestratorContract::class)
            ->availableMethods(['amount' => '50.0000']);

        $this->assertNotContains(PaymentMethod::Cod, $methods);
    }

    public function test_cod_settings_saved_from_admin(): void
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');
        $zone = ShippingZone::factory()->create();

        $this->actingAs($user, 'web')
            ->put(route('admin.payments.gateways.update', 'cod'), [
                'is_enabled' => '1',
                'mode' => PaymentMode::Test->value,
                'settings' => [
                    'max_order_amount' => '250.00',
                    'allowed_shipping_zone_ids' => $zone->id,
                ],
            ])
            ->assertRedirect(route('admin.payments.gateways.edit', 'cod'));

        $settings = $this->app->make(PaymentGatewaySettingsService::class)->for('cod')->settings;
        $this->assertSame('250.00', $settings['max_order_amount']);
        $this->assertSame($zone->id, $settings['allowed_shipping_zone_ids']);
    }

    private function enableCod(): void
    {
        $this->app->make(PaymentGatewaySettingsService::class)->update('cod', [
            'is_enabled' => true,
            'mode' => PaymentMode::Test->value,
            'settings' => [],
        ]);
    }

    /**
     * @param  array<string, string>  $settings
     */
    private function configureCod(array $settings): void
    {
        $this->app->make(PaymentGatewaySettingsService::class)->update('cod', [
            'is_enabled' => true,
            'mode' => PaymentMode::Test->value,
            'settings' => $settings,
        ]);
    }
}
