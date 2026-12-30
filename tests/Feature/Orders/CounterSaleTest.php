<?php

namespace Tests\Feature\Orders;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Contracts\InventoryAdjustmentContract;
use App\Modules\Inventory\Contracts\InventoryStockContract;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Contracts\PaymentOrchestratorContract;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Gateways\CounterPaymentGateway;
use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CounterSaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    #[DataProvider('stockPolicies')]
    public function test_sale_is_paid_completed_and_reduces_stock(string $policy): void
    {
        $this->updateStore(['inventory_settings' => ['stock_reduction_policy' => $policy]]);
        $variant = $this->variantWithStock(10);

        $response = $this->actingAs($this->cashier(), 'web')
            ->post(route('admin.counter-sale.store'), $this->sale($variant, 3, ['payment_method' => 'upi', 'customer_name' => 'Asha']));

        $order = Order::query()->sole();
        $response->assertRedirect(route('admin.counter-sale.receipt', $order));
        $this->assertSame(OrderStatus::Completed, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame('59.9700', $order->grand_total);
        $this->assertSame(PaymentMethod::Upi, $order->latestPayment->method);
        $this->assertSame('7.000', app(InventoryStockContract::class)->availableQuantity($variant));

        $this->get(route('admin.counter-sale.receipt', $order))
            ->assertOk()
            ->assertSee('Asha')
            ->assertSee('59.97')
            ->assertSee('Download')
            ->assertSee('Share');
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('UPI');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function stockPolicies(): array
    {
        return ['stock reduced on placement' => ['on_place'], 'stock reduced on payment' => ['on_payment']];
    }

    public function test_sale_charges_the_shop_price_not_the_online_price(): void
    {
        $variant = $this->variantWithStock(5);
        $variant->update(['online_price' => '9.0000']);

        $this->actingAs($this->cashier(), 'web')->post(route('admin.counter-sale.store'), $this->sale($variant, 1));

        $this->assertSame('19.9900', Order::query()->sole()->grand_total);
    }

    public function test_sale_is_not_saved_when_stock_is_short(): void
    {
        $variant = $this->variantWithStock(2);

        $this->actingAs($this->cashier(), 'web')
            ->from(route('admin.counter-sale.create'))
            ->post(route('admin.counter-sale.store'), $this->sale($variant, 3))
            ->assertRedirect(route('admin.counter-sale.create'))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame('2.000', app(InventoryStockContract::class)->availableQuantity($variant));

        $this->get(route('admin.counter-sale.create'))->assertOk()->assertSee('"quantity":"3"', false);
    }

    public function test_quote_warns_when_stock_is_short_unless_backorders_are_allowed(): void
    {
        $variant = $this->variantWithStock(2);
        $payload = ['items' => [['variant_id' => $variant->id, 'quantity' => 3]]];
        $cashier = $this->cashier();

        $response = $this->actingAs($cashier, 'web')
            ->postJson(route('admin.counter-sale.quote'), $payload)
            ->assertUnprocessable();
        $this->assertStringStartsWith('Only 2 of ', $response->json('message'));

        $this->updateStore(['inventory_settings' => ['allow_backorders' => true]]);

        $this->actingAs($cashier, 'web')->postJson(route('admin.counter-sale.quote'), $payload)->assertOk();
    }

    public function test_submitting_the_same_sale_twice_records_it_once(): void
    {
        $variant = $this->variantWithStock(10);
        $cashier = $this->cashier();
        $sale = $this->sale($variant, 2);

        $this->actingAs($cashier, 'web')->post(route('admin.counter-sale.store'), $sale);
        $this->actingAs($cashier, 'web')->post(route('admin.counter-sale.store'), $sale)->assertRedirect();

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame('8.000', app(InventoryStockContract::class)->availableQuantity($variant));
    }

    #[DataProvider('taxModes')]
    public function test_quote_applies_discount_before_tax(bool $pricesIncludeTax, string $tax, string $total): void
    {
        $this->updateStore(['tax_settings' => [
            'tax_enabled' => true,
            'prices_include_tax' => $pricesIncludeTax,
            'default_tax_rate' => 10,
            'tax_label' => 'GST',
        ]]);
        $variant = $this->variantWithStock(10);
        $variant->update(['regular_price' => '60.0000']);

        $this->actingAs($this->cashier(), 'web')
            ->postJson(route('admin.counter-sale.quote'), [
                'items' => [['variant_id' => $variant->id, 'quantity' => 2]],
                'discount_total' => '10',
            ])
            ->assertOk()
            ->assertJsonPath('data.subtotal', '120.0000')
            ->assertJsonPath('data.tax_total', $tax)
            ->assertJsonPath('data.grand_total', $total);
    }

    /**
     * @return array<string, array{bool, string, string}>
     */
    public static function taxModes(): array
    {
        return [
            'tax added on top' => [false, '11.0000', '121.0000'],
            'tax already in the price' => [true, '10.0000', '110.0000'],
        ];
    }

    public function test_discount_larger_than_the_sale_is_rejected(): void
    {
        $variant = $this->variantWithStock(10);

        $this->actingAs($this->cashier(), 'web')
            ->post(route('admin.counter-sale.store'), $this->sale($variant, 1, ['discount_total' => '20']))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_refunding_a_sale_returns_the_stock(): void
    {
        $this->updateStore(['inventory_settings' => ['stock_restoration_policy' => 'on_cancel_or_refund']]);
        $variant = $this->variantWithStock(10);
        $owner = $this->cashier('store_owner');
        $this->actingAs($owner, 'web')->post(route('admin.counter-sale.store'), $this->sale($variant, 4));
        $order = Order::query()->sole();

        $this->actingAs($owner, 'web')->post(route('admin.orders.refund', $order))->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::Refunded, $order->fresh()->status);
        $this->assertSame('10.000', app(InventoryStockContract::class)->availableQuantity($variant));
    }

    public function test_search_finds_published_products_by_barcode_with_stock(): void
    {
        $variant = $this->variantWithStock(6);
        $variant->update(['barcode' => '8901234567890']);
        Product::factory()->create()->variants()->firstOrFail()->update(['barcode' => '8901234567891']);

        $this->actingAs($this->cashier(), 'web')
            ->getJson(route('admin.counter-sale.products', ['q' => '890123456789']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.variant_id', $variant->id)
            ->assertJsonPath('data.0.stock', '6.000')
            ->assertJsonMissingPath('data.0.cost');
    }

    public function test_users_who_cannot_manage_orders_are_forbidden(): void
    {
        $user = $this->cashier('product_manager');
        $variant = $this->variantWithStock(5);

        $this->actingAs($user, 'web')->get(route('admin.counter-sale.create'))->assertForbidden();
        $this->actingAs($user, 'web')->post(route('admin.counter-sale.store'), $this->sale($variant, 1))->assertForbidden();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_receipt_offers_image_download_and_share_actions(): void
    {
        $variant = $this->variantWithStock(5);
        $this->actingAs($this->cashier(), 'web')
            ->post(route('admin.counter-sale.store'), $this->sale($variant, 1, ['customer_name' => 'Asha']));
        $order = Order::query()->sole();

        $this->get(route('admin.counter-sale.receipt', $order))
            ->assertOk()
            ->assertSee('data-receipt-download', false)
            ->assertSee('data-receipt-share', false)
            ->assertSee('receipt-'.$order->number.'.png')
            ->assertDontSee('receipt-'.$order->number.'.html');
    }

    public function test_counter_payments_are_not_offered_on_the_website(): void
    {
        $this->assertNotContains(PaymentMethod::Cash, app(PaymentOrchestratorContract::class)->availableMethods());

        $this->post(route('storefront.checkout.store'), ['payment_method' => 'cash'])->assertSessionHasErrors('payment_method');
        $this->postJson('/payments/webhooks/'.CounterPaymentGateway::IDENTIFIER)->assertNotFound();
    }

    private function cashier(string $role = 'order_manager'): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function variantWithStock(int $quantity): ProductVariant
    {
        $variant = Product::factory()->published()->create()->variants()->firstOrFail();
        app(InventoryAdjustmentContract::class)->adjust($variant, ['absolute' => $quantity, 'reason' => 'Opening stock']);

        return $variant;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function updateStore(array $attributes): void
    {
        $current = app(StoreSettingsContract::class)->current();

        if (isset($attributes['inventory_settings'])) {
            $attributes['inventory_settings'] = [...$current->inventory, ...$attributes['inventory_settings']];
        }

        app(StoreSettingsContract::class)->update($attributes);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function sale(ProductVariant $variant, int $quantity, array $overrides = []): array
    {
        return [
            'sale_key' => (string) Str::ulid(),
            'items' => [['variant_id' => $variant->id, 'quantity' => $quantity]],
            'payment_method' => 'cash',
            ...$overrides,
        ];
    }
}
