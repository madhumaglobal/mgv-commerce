<?php

namespace Tests\Feature\Catalog;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Contracts\InventoryAdjustmentContract;
use App\Modules\Inventory\Contracts\InventoryStockContract;
use App\Modules\Orders\Models\Order;
use App\Modules\Purchases\Models\Purchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LooseCommodityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_selling_weight_reduces_stock_by_the_quantity_sold(): void
    {
        $variant = $this->weightVariant('10');

        $this->actingAs($this->user('order_manager'), 'web')
            ->post(route('admin.counter-sale.store'), $this->sale($variant, '2.500'))
            ->assertRedirect();

        $this->assertSame('7.500', app(InventoryStockContract::class)->availableQuantity($variant));
        $this->assertSame('2.500', Order::query()->sole()->items()->sole()->quantity);
    }

    public function test_piece_product_rejects_a_fractional_quantity(): void
    {
        $variant = $this->pieceVariant(5);

        $this->actingAs($this->user('order_manager'), 'web')
            ->from(route('admin.counter-sale.create'))
            ->post(route('admin.counter-sale.store'), $this->sale($variant, '1.5'))
            ->assertRedirect(route('admin.counter-sale.create'))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame('5.000', app(InventoryStockContract::class)->availableQuantity($variant));
    }

    public function test_counter_sale_charges_the_entered_price_per_unit(): void
    {
        $variant = $this->weightVariant('20');
        $variant->update(['regular_price' => '40.0000']);
        $cashier = $this->user('order_manager');
        $items = [['variant_id' => $variant->id, 'quantity' => '2.5', 'unit_price' => '42.50']];

        $this->actingAs($cashier, 'web')
            ->postJson(route('admin.counter-sale.quote'), [
                'items' => [['variant_id' => $variant->id, 'quantity' => '2']],
            ])
            ->assertOk()
            ->assertJsonPath('data.grand_total', '80.0000');

        $this->actingAs($cashier, 'web')
            ->postJson(route('admin.counter-sale.quote'), ['items' => $items])
            ->assertOk()
            ->assertJsonPath('data.grand_total', '106.2500');

        $this->actingAs($cashier, 'web')
            ->post(route('admin.counter-sale.store'), [...$this->sale($variant, '2.5'), 'items' => $items])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $order = Order::query()->sole();
        $item = $order->items()->sole();
        $this->assertSame('106.2500', $order->grand_total);
        $this->assertSame('42.5000', $item->unit_price);
        $this->assertSame('42.5000', $item->product_snapshot['unit_price']);
        $this->assertSame('40.0000', $variant->fresh()->regular_price);
    }

    #[TestWith(['-1'])]
    #[TestWith(['12.345'])]
    #[TestWith(['abc'])]
    #[TestWith([''])]
    public function test_counter_sale_rejects_an_invalid_price_per_unit(string $unitPrice): void
    {
        $variant = $this->weightVariant('20');
        $items = [['variant_id' => $variant->id, 'quantity' => '2', 'unit_price' => $unitPrice]];

        $this->actingAs($this->user('order_manager'), 'web')
            ->postJson(route('admin.counter-sale.quote'), ['items' => $items])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.unit_price');

        $this->post(route('admin.counter-sale.store'), [...$this->sale($variant, '2'), 'items' => $items])
            ->assertSessionHasErrors('items.0.unit_price');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_rejected_counter_sale_keeps_the_entered_price_per_unit(): void
    {
        $variant = $this->weightVariant('1');
        $items = [['variant_id' => $variant->id, 'quantity' => '2', 'unit_price' => '37.5']];

        $this->actingAs($this->user('order_manager'), 'web')
            ->from(route('admin.counter-sale.create'))
            ->followingRedirects()
            ->post(route('admin.counter-sale.store'), [...$this->sale($variant, '2'), 'items' => $items])
            ->assertOk()
            ->assertSee('"unit_price":"37.50"', false);
    }

    public function test_purchase_adds_fractional_stock_and_defaults_to_the_cost_price(): void
    {
        $variant = $this->weightVariant('1');
        $variant->update(['cost_price' => '32.5000']);

        $buyer = $this->user('inventory_manager');

        $this->actingAs($buyer, 'web')
            ->getJson(route('admin.purchases.products', ['q' => $variant->sku]))
            ->assertOk()
            ->assertJsonPath('data.0.cost', '32.5000')
            ->assertJsonPath('data.0.unit', 'Kg');

        $this->actingAs($buyer, 'web')
            ->post(route('admin.purchases.store'), [
                'entry_key' => (string) Str::ulid(),
                'purchased_on' => now()->toDateString(),
                'items' => [['variant_id' => $variant->id, 'quantity' => '10.250', 'unit_cost' => '32.50']],
            ])
            ->assertRedirect();

        $this->assertSame('11.250', app(InventoryStockContract::class)->availableQuantity($variant));
        $this->assertSame('10.250', Purchase::query()->sole()->items()->sole()->quantity);
    }

    public function test_website_cart_accepts_half_a_kilogram_at_the_product_price(): void
    {
        $variant = $this->weightVariant('5');
        $variant->update(['regular_price' => '50.0000']);

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => '0.500',
        ])->assertRedirect(route('storefront.cart'));

        $this->get(route('storefront.cart'))
            ->assertOk()
            ->assertSee('25.00')
            ->assertSee('/ Kg')
            ->assertDontSee('/ kg');
    }

    public function test_retiring_daily_rates_moves_the_rate_in_force_onto_the_product(): void
    {
        $this->travelTo('2026-12-29 12:00:00');
        $variant = $this->weightVariant('3');
        $variant->update(['regular_price' => '40.0000', 'cost_price' => '30.0000']);
        $migration = require app_path('Modules/Catalog/Database/Migrations/2026_12_29_052250_move_daily_rates_to_product_prices.php');
        $migration->down();

        foreach ([['2026-12-27', '44'], ['2026-12-28', '48.25'], ['2026-12-30', '60']] as [$date, $selling]) {
            DB::table('variant_daily_rates')->insert([
                'id' => (string) Str::ulid(),
                'product_variant_id' => $variant->id,
                'rate_date' => $date.' 00:00:00',
                'selling_price' => $selling,
                'buying_price' => $date === '2026-12-28' ? '35' : '20',
            ]);
        }

        $migration->up();

        $variant->refresh();
        $this->assertSame('48.2500', $variant->shopPrice());
        $this->assertSame('35.0000', $variant->cost_price);
        $this->assertFalse(Schema::hasTable('variant_daily_rates'));
    }

    public function test_manual_order_saves_products_at_the_entered_price_per_unit(): void
    {
        Mail::fake();
        $variant = $this->weightVariant('20');
        $variant->update(['regular_price' => '40.0000']);

        $this->actingAs($this->user('order_manager'), 'web')
            ->get(route('admin.orders.create'))
            ->assertOk()
            ->assertSee(route('admin.orders.products'), false)
            ->assertSee('data-line-field="unit_price"', false);

        $this->getJson(route('admin.orders.products', ['q' => $variant->sku]))
            ->assertOk()
            ->assertJsonPath('data.0.variant_id', $variant->id)
            ->assertJsonPath('data.0.price', '40.0000')
            ->assertJsonPath('data.0.unit', 'Kg');

        $this->post(route('admin.orders.store'), $this->manualOrder([
            ['variant_id' => $variant->id, 'quantity' => '2.5', 'unit_price' => '38.00'],
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $order = Order::query()->sole();
        $item = $order->items()->sole();
        $this->assertSame('95.0000', $order->subtotal);
        $this->assertSame($variant->id, $item->product_variant_id);
        $this->assertSame($variant->product_id, $item->product_id);
        $this->assertSame($variant->sku, $item->sku);
        $this->assertSame('38.0000', $item->unit_price);
        $this->assertSame('2.5 Kg', $item->formattedQuantity());
        $this->assertSame('17.500', app(InventoryStockContract::class)->availableQuantity($variant));

        $this->post(route('admin.orders.cancel', $order))->assertSessionHasNoErrors();
        $this->assertSame('20.000', app(InventoryStockContract::class)->availableQuantity($variant));
    }

    public function test_manual_order_is_not_saved_when_stock_is_short(): void
    {
        Mail::fake();
        $variant = $this->weightVariant('1');

        $this->actingAs($this->user('order_manager'), 'web')
            ->from(route('admin.orders.create'))
            ->post(route('admin.orders.store'), $this->manualOrder([
                ['variant_id' => $variant->id, 'quantity' => '2', 'unit_price' => '38'],
            ]))
            ->assertRedirect(route('admin.orders.create'))
            ->assertSessionHasErrors('order');

        $this->assertDatabaseCount('orders', 0);
        $this->get(route('admin.orders.create'))->assertOk()->assertSee('"unit_price":"38.00"', false);
    }

    public function test_manual_order_rejects_fractional_pieces_and_unknown_products(): void
    {
        Mail::fake();
        $variant = $this->pieceVariant(5);

        $this->actingAs($this->user('order_manager'), 'web')
            ->post(route('admin.orders.store'), $this->manualOrder([
                ['variant_id' => $variant->id, 'quantity' => '1.5', 'unit_price' => '10'],
            ]))
            ->assertSessionHasErrors(['order' => 'Quantity must be a whole number for this product.']);

        $this->post(route('admin.orders.store'), $this->manualOrder([
            ['variant_id' => (string) Str::ulid(), 'quantity' => '1', 'unit_price' => '10'],
        ]))->assertSessionHasErrors(['order' => 'One of the items is no longer for sale. Remove it and try again.']);

        $this->post(route('admin.orders.store'), $this->manualOrder([
            ['quantity' => '1', 'unit_price' => '10'],
        ]))->assertSessionHasErrors('items.0.name');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_product_search_is_forbidden_without_order_management(): void
    {
        $this->actingAs($this->user('product_manager'), 'web')
            ->getJson(route('admin.orders.products', ['q' => 'rice']))
            ->assertForbidden();
    }

    private function weightVariant(string $stock): ProductVariant
    {
        $variant = Product::factory()->published()->create(['sold_by' => 'weight'])->variants()->firstOrFail();
        app(InventoryAdjustmentContract::class)->adjust($variant, ['absolute' => $stock, 'reason' => 'Opening stock']);

        return $variant->fresh(['product']);
    }

    private function pieceVariant(int $stock): ProductVariant
    {
        $variant = Product::factory()->published()->create()->variants()->firstOrFail();
        app(InventoryAdjustmentContract::class)->adjust($variant, ['absolute' => $stock, 'reason' => 'Opening stock']);

        return $variant;
    }

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    /**
     * @param  list<array<string, string>>  $items
     * @return array<string, mixed>
     */
    private function manualOrder(array $items): array
    {
        return [
            'email' => 'buyer@example.com',
            'customer_name' => 'Buyer Person',
            'currency' => 'INR',
            'payment_method' => 'cod',
            'billing_address' => [
                'name' => 'Buyer Person',
                'line1' => '10 Market St',
                'city' => 'Austin',
                'postal_code' => '78701',
                'country_code' => 'IN',
            ],
            'items' => $items,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sale(ProductVariant $variant, string $quantity): array
    {
        return [
            'sale_key' => (string) Str::ulid(),
            'items' => [['variant_id' => $variant->id, 'quantity' => $quantity]],
            'payment_method' => 'cash',
        ];
    }
}
