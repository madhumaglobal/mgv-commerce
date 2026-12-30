<?php

namespace Tests\Feature\Orders;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Support\Money;
use App\Models\User;
use App\Modules\Customers\Models\Customer;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Shipping\Enums\ShipmentStatus;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Providers\ManualShippingProvider;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderShipmentSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_order_settings_page_shows_the_shipment_toggle(): void
    {
        $this->actingAs($this->storeOwner(), 'web')
            ->get(route('admin.store.settings.edit', 'orders'))
            ->assertOk()
            ->assertSee('Enable shipments')
            ->assertSee('name="shipments_enabled"', false);
    }

    public function test_order_page_shows_shipment_information_by_default(): void
    {
        $order = $this->orderWithItem();

        $this->actingAs($this->storeOwner(), 'web')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Shipments')
            ->assertSee('No shipments yet.')
            ->assertSee('Create shipment');
    }

    public function test_turning_shipments_off_hides_shipment_information_on_the_order_page(): void
    {
        $customer = Customer::factory()->create();
        $order = $this->orderWithItem(['customer_id' => $customer->id]);
        $owner = $this->storeOwner();

        $this->actingAs($owner, 'web')
            ->put(route('admin.store.settings.update', 'orders'), $this->orderSettingsPayload([
                'shipments_enabled' => '0',
            ]))
            ->assertRedirect(route('admin.store.settings.edit', 'orders'))
            ->assertSessionHasNoErrors();

        $this->assertFalse(app(StoreSettingsContract::class)->current()->showsShipments());

        $this->actingAs($owner, 'web')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertDontSee('No shipments yet.')
            ->assertDontSee('Create shipment')
            ->assertDontSee('Shipment status is independent of order status.')
            ->assertDontSee('<dt>Shipment</dt>', false);

        $this->actingAs($customer, 'customer')
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertDontSee('Shipments')
            ->assertDontSee('No shipment updates yet.');
    }

    public function test_turning_shipments_back_on_restores_order_page_shipment_information(): void
    {
        $order = $this->orderWithItem();
        $owner = $this->storeOwner();

        $this->actingAs($owner, 'web')
            ->put(route('admin.store.settings.update', 'orders'), $this->orderSettingsPayload([
                'shipments_enabled' => '0',
            ]))
            ->assertRedirect(route('admin.store.settings.edit', 'orders'));

        $this->actingAs($owner, 'web')
            ->put(route('admin.store.settings.update', 'orders'), $this->orderSettingsPayload([
                'shipments_enabled' => '1',
            ]))
            ->assertRedirect(route('admin.store.settings.edit', 'orders'))
            ->assertSessionHasNoErrors();

        $this->assertTrue(app(StoreSettingsContract::class)->current()->showsShipments());

        $this->actingAs($owner, 'web')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('No shipments yet.')
            ->assertSee('Create shipment');
    }

    public function test_shipment_cannot_be_created_when_shipments_are_disabled(): void
    {
        $owner = $this->storeOwner();
        $order = $this->orderWithItem();
        $item = $order->items()->firstOrFail();

        app(StoreSettingsContract::class)->update([
            'order_settings' => array_merge(
                app(StoreSettingsContract::class)->current()->orders,
                ['shipments_enabled' => false],
            ),
        ]);

        $this->actingAs($owner, 'web')
            ->post(route('admin.shipping.orders.shipments.store', $order), [
                'status' => ShipmentStatus::Processing->value,
                'provider_key' => ManualShippingProvider::KEY,
                'items' => [
                    ['order_item_id' => $item->id, 'quantity' => 1],
                ],
            ])
            ->assertNotFound();

        $this->assertSame(0, Shipment::query()->where('order_id', $order->id)->whereHas('items')->count());
    }

    public function test_product_manager_cannot_change_shipment_settings(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $this->actingAs($user, 'web')
            ->put(route('admin.store.settings.update', 'orders'), $this->orderSettingsPayload([
                'shipments_enabled' => '0',
            ]))
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function orderSettingsPayload(array $overrides = []): array
    {
        return array_merge([
            'guest_checkout' => '1',
            'auto_confirm_orders' => '0',
            'allow_reorder' => '1',
            'allow_cod' => '1',
            'allow_card' => '1',
            'allow_razorpay' => '1',
            'allow_stripe' => '1',
            'shipments_enabled' => '1',
            'minimum_order_amount' => '0.00',
            'order_number_prefix' => 'MGV-',
            'order_number_format' => '{prefix}{ymd}-{rand}',
            'invoice_number_prefix' => 'INV-',
            'invoice_number_format' => '{prefix}{ymd}-{rand}',
        ], $overrides);
    }

    private function storeOwner(): User
    {
        $user = User::factory()->create();
        $user->assignRole('store_owner');

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function orderWithItem(array $overrides = []): Order
    {
        $order = Order::factory()->create($overrides);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'name' => 'Mug',
            'sku' => 'MUG-1',
            'quantity' => 1,
            'unit_price' => Money::of('10.0000'),
            'line_total' => Money::of('10.0000'),
            'tax_rate' => Money::zero(),
            'tax_amount' => Money::zero(),
        ]);

        return $order->fresh(['items']);
    }
}
