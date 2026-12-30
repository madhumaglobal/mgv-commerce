<?php

namespace Tests\Feature\Shipping;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Support\Money;
use App\Models\User;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Shipping\Contracts\ShipmentManagementContract;
use App\Modules\Shipping\Contracts\ShippingProviderInterface;
use App\Modules\Shipping\Contracts\ShippingProviderRegistryContract;
use App\Modules\Shipping\Enums\ShipmentStatus;
use App\Modules\Shipping\Exceptions\ShipmentException;
use App\Modules\Shipping\Mail\ShipmentUpdatedMail;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Models\ShipmentStatusHistory;
use App\Modules\Shipping\Providers\ManualShippingProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ShipmentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_manual_provider_is_registered_and_order_status_stays_separate(): void
    {
        $registry = app(ShippingProviderRegistryContract::class);
        $this->assertTrue($registry->has(ManualShippingProvider::KEY));
        $this->assertInstanceOf(ShippingProviderInterface::class, $registry->get(ManualShippingProvider::KEY));

        [$order, $itemA, $itemB] = $this->orderWithItems();

        $shipment = app(ShipmentManagementContract::class)->createForOrder($order, [
            'status' => ShipmentStatus::Shipped->value,
            'tracking_number' => 'TRK-100',
            'tracking_url' => 'https://track.example/TRK-100',
            'provider_name' => 'Local Courier',
            'items' => [
                ['order_item_id' => $itemA->id, 'quantity' => 1],
            ],
        ], (string) User::factory()->create()->id);

        $this->assertSame(ShipmentStatus::Shipped, $shipment->status);
        $this->assertSame('Local Courier', $shipment->provider_name);
        $this->assertSame('TRK-100', $shipment->tracking_number);
        $this->assertNotNull($shipment->shipped_at);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertDatabaseHas('shipment_items', [
            'shipment_id' => $shipment->id,
            'order_item_id' => $itemA->id,
            'quantity' => 1,
        ]);
        $this->assertSame(1, ShipmentStatusHistory::query()->where('shipment_id', $shipment->id)->count());
    }

    public function test_partial_shipments_and_oversell_prevention(): void
    {
        [$order, $itemA, $itemB] = $this->orderWithItems();
        $service = app(ShipmentManagementContract::class);

        $first = $service->createForOrder($order, [
            'status' => ShipmentStatus::Shipped->value,
            'items' => [
                ['order_item_id' => $itemA->id, 'quantity' => 1],
                ['order_item_id' => $itemB->id, 'quantity' => 1],
            ],
        ]);

        $remaining = $service->remainingQuantities($order->fresh(['items']));
        $this->assertSame('1.000', $remaining[$itemA->id]);
        $this->assertSame('1.000', $remaining[$itemB->id]);

        $second = $service->createForOrder($order, [
            'status' => ShipmentStatus::Processing->value,
            'items' => [
                ['order_item_id' => $itemA->id, 'quantity' => 1],
            ],
        ]);

        $this->assertSame(2, $second->sequence);
        $this->assertSame('0.000', $service->remainingQuantities($order->fresh(['items']))[$itemA->id]);

        $this->expectException(ShipmentException::class);
        $service->createForOrder($order, [
            'status' => ShipmentStatus::Processing->value,
            'items' => [
                ['order_item_id' => $itemA->id, 'quantity' => 1],
            ],
        ]);
    }

    public function test_admin_can_create_and_update_shipment_with_customer_notification(): void
    {
        Mail::fake();

        $admin = User::factory()->create();
        $admin->assignRole('store_owner');

        [$order, $itemA] = $this->orderWithItems(['email' => 'ship-me@example.com']);

        $this->actingAs($admin, 'web')
            ->post(route('admin.shipping.orders.shipments.store', $order), [
                'status' => ShipmentStatus::Shipped->value,
                'tracking_number' => 'TRK-200',
                'tracking_url' => 'https://track.example/TRK-200',
                'provider_key' => ManualShippingProvider::KEY,
                'provider_name' => 'Manual Desk',
                'notes' => 'Left with reception',
                'notify_customer' => '1',
                'items' => [
                    ['order_item_id' => $itemA->id, 'quantity' => 2],
                ],
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $shipment = Shipment::query()
            ->where('order_id', $order->id)
            ->whereHas('items')
            ->firstOrFail();

        Mail::assertQueued(ShipmentUpdatedMail::class);

        $this->actingAs($admin, 'web')
            ->put(route('admin.shipping.shipments.update', $shipment), [
                'status' => ShipmentStatus::Delivered->value,
                'tracking_number' => 'TRK-200',
                'tracking_url' => 'https://track.example/TRK-200',
                'notify_customer' => '1',
                'history_note' => 'Delivered to customer',
            ])
            ->assertRedirect();

        $shipment->refresh();
        $this->assertSame(ShipmentStatus::Delivered, $shipment->status);
        $this->assertNotNull($shipment->delivered_at);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertTrue(
            ShipmentStatusHistory::query()
                ->where('shipment_id', $shipment->id)
                ->where('to_status', ShipmentStatus::Delivered->value)
                ->exists()
        );

        $this->actingAs($admin, 'web')
            ->get(route('admin.shipping.shipments.show', $shipment))
            ->assertOk()
            ->assertSee('TRK-200')
            ->assertSee('Shipment history');
    }

    public function test_cancelled_order_cannot_receive_new_shipments(): void
    {
        [$order, $itemA] = $this->orderWithItems();
        $order->forceFill(['status' => OrderStatus::Cancelled])->save();

        $this->expectException(ShipmentException::class);
        app(ShipmentManagementContract::class)->createForOrder($order, [
            'status' => ShipmentStatus::Processing->value,
            'items' => [['order_item_id' => $itemA->id, 'quantity' => 1]],
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: Order, 1: OrderItem, 2: OrderItem}
     */
    private function orderWithItems(array $overrides = []): array
    {
        $order = Order::factory()->create(array_merge([
            'status' => OrderStatus::Pending,
            'email' => 'buyer@example.com',
        ], $overrides));

        $itemA = OrderItem::query()->create([
            'order_id' => $order->id,
            'name' => 'Mug',
            'sku' => 'MUG-1',
            'quantity' => 2,
            'unit_price' => Money::of('10.0000'),
            'line_total' => Money::of('20.0000'),
            'tax_rate' => Money::zero(),
            'tax_amount' => Money::zero(),
        ]);

        $itemB = OrderItem::query()->create([
            'order_id' => $order->id,
            'name' => 'Tee',
            'sku' => 'TEE-1',
            'quantity' => 2,
            'unit_price' => Money::of('15.0000'),
            'line_total' => Money::of('30.0000'),
            'tax_rate' => Money::zero(),
            'tax_amount' => Money::zero(),
        ]);

        return [$order->fresh(['items']), $itemA, $itemB];
    }
}
