<?php

namespace Tests\Feature\Catalog;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\WeightUnit;
use App\Modules\Inventory\Contracts\InventoryAdjustmentContract;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class WeightUnitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_units_screen_lists_the_built_in_units(): void
    {
        $this->actingAs($this->user('product_manager'), 'web')
            ->get(route('admin.weight-units.index'))
            ->assertOk()
            ->assertSeeInOrder(['Gram', 'Kg', 'Quintal', 'Tonne', 'Ton'])
            ->assertDontSee('>quintal<', false)
            ->assertDontSee('>kg<', false);
    }

    public function test_product_form_lists_units_from_gram_then_kg_then_quintal(): void
    {
        $this->actingAs($this->user('product_manager'), 'web')
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSeeInOrder(['Gram (G)', 'Kg', 'Quintal', 'Tonne (Ton)'])
            ->assertDontSee('Kilogram (kg)')
            ->assertDontSee('Gram (g)')
            ->assertDontSee('Quintal (quintal)')
            ->assertDontSee('Tonne (ton)')
            ->assertSee('data-symbol="Quintal"', false)
            ->assertDontSee('data-symbol="quintal"', false);
    }

    public function test_guest_is_redirected_from_the_units_screen(): void
    {
        $this->get(route('admin.weight-units.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_order_manager_can_view_units_but_cannot_create_one(): void
    {
        $viewer = $this->user('order_manager');

        $this->actingAs($viewer, 'web')
            ->get(route('admin.weight-units.index'))
            ->assertOk();

        $this->actingAs($viewer, 'web')
            ->get(route('admin.weight-units.create'))
            ->assertForbidden();

        $this->actingAs($viewer, 'web')
            ->post(route('admin.weight-units.store'), [
                'name' => 'Bag',
                'symbol' => 'bag',
                'kg_factor' => '50',
            ])
            ->assertForbidden();
    }

    public function test_product_manager_can_add_a_custom_unit(): void
    {
        $this->actingAs($this->user('product_manager'), 'web')
            ->post(route('admin.weight-units.store'), [
                'name' => 'bag',
                'symbol' => 'bag',
                'kg_factor' => '50',
                'is_active' => '1',
                'sort_order' => '60',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('weight_units', [
            'name' => 'Bag',
            'symbol' => 'Bag',
            'is_system' => false,
        ]);
    }

    public function test_built_in_unit_cannot_be_deleted(): void
    {
        $kg = WeightUnit::query()->where('code', 'kg')->firstOrFail();

        $this->actingAs($this->user('product_manager'), 'web')
            ->from(route('admin.weight-units.edit', $kg))
            ->delete(route('admin.weight-units.destroy', $kg))
            ->assertRedirect(route('admin.weight-units.edit', $kg))
            ->assertSessionHasErrors('unit');

        $this->assertDatabaseHas('weight_units', ['code' => 'kg']);
    }

    public function test_zero_kilogram_factor_is_rejected(): void
    {
        $this->actingAs($this->user('product_manager'), 'web')
            ->from(route('admin.weight-units.create'))
            ->post(route('admin.weight-units.store'), [
                'name' => 'Empty',
                'symbol' => 'empty',
                'kg_factor' => '0',
            ])
            ->assertRedirect(route('admin.weight-units.create'))
            ->assertSessionHasErrors('kg_factor');
    }

    public function test_weight_product_can_be_sold_in_quintals(): void
    {
        $this->actingAs($this->user('product_manager'), 'web')
            ->post(route('admin.products.store'), [
                'name' => 'Wheat',
                'type' => 'simple',
                'status' => 'published',
                'sku' => 'WHEAT-Q',
                'sold_by' => 'weight',
                'weight_unit' => 'quintal',
                'regular_price' => '2200',
            ])
            ->assertRedirect();

        $product = Product::query()->where('sku', 'WHEAT-Q')->firstOrFail();
        $this->assertSame('quintal', $product->weight_unit);
        $this->assertSame('Quintal', $product->quantityUnit());

        $this->actingAs($this->user('product_manager'), 'web')
            ->get(route('admin.products.index', ['q' => 'Wheat']))
            ->assertOk()
            ->assertSee('/ Quintal')
            ->assertDontSee('/ quintal');
    }

    public function test_cart_shows_the_product_unit_instead_of_kilograms(): void
    {
        $variant = Product::factory()->published()->create([
            'sold_by' => 'weight',
            'weight_unit' => 'quintal',
        ])->variants()->firstOrFail();
        app(InventoryAdjustmentContract::class)->adjust($variant, ['absolute' => '4', 'reason' => 'Opening stock']);
        $variant->update(['regular_price' => '2200.0000']);

        $this->post(route('storefront.cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => '0.500',
        ])->assertRedirect(route('storefront.cart'));

        $this->get(route('storefront.cart'))
            ->assertOk()
            ->assertSee('1100.00')
            ->assertSee('/ Quintal')
            ->assertDontSee('/ quintal')
            ->assertDontSee('/ Kg');
    }

    public function test_counter_sale_snapshots_the_product_unit_on_the_order(): void
    {
        $variant = Product::factory()->published()->create([
            'sold_by' => 'weight',
            'weight_unit' => 'g',
        ])->variants()->firstOrFail();
        app(InventoryAdjustmentContract::class)->adjust($variant, ['absolute' => '500', 'reason' => 'Opening stock']);

        $this->actingAs($this->user('order_manager'), 'web')
            ->post(route('admin.counter-sale.store'), [
                'sale_key' => (string) str()->ulid(),
                'items' => [['variant_id' => $variant->id, 'quantity' => '250']],
                'payment_method' => 'cash',
            ])
            ->assertRedirect();

        $item = Order::query()->sole()->items()->sole();
        $this->assertSame('G', $item->quantityUnit());
        $this->assertSame('250 G', $item->formattedQuantity());
    }

    public function test_updating_a_unit_capitalises_its_name_and_symbol(): void
    {
        $unit = WeightUnit::factory()->create(['name' => 'box', 'symbol' => 'box']);

        $this->actingAs($this->user('product_manager'), 'web')
            ->get(route('admin.weight-units.edit', $unit))
            ->assertOk()
            ->assertSee('value="Box"', false)
            ->assertDontSee('value="box"', false);

        $this->actingAs($this->user('product_manager'), 'web')
            ->put(route('admin.weight-units.update', $unit), [
                'name' => 'crate',
                'symbol' => 'crt',
                'kg_factor' => '10',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.weight-units.edit', $unit))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('weight_units', [
            'id' => $unit->id,
            'name' => 'Crate',
            'symbol' => 'Crt',
        ]);
    }

    public function test_orders_saved_with_a_lowercase_unit_show_it_capitalised(): void
    {
        $order = Order::factory()->create();
        $item = $order->items()->create([
            'name' => 'Rice',
            'sku' => 'RICE-OLD',
            'quantity' => '2.5',
            'unit_price' => '40.0000',
            'line_total' => '100.0000',
            'tax_rate' => '0',
            'tax_amount' => '0',
            'product_snapshot' => ['unit' => 'kg'],
        ]);

        $this->assertSame('Kg', $item->quantityUnit());

        $this->actingAs($this->user('order_manager'), 'web')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('2.5 Kg')
            ->assertDontSee('2.5 kg');
    }

    public function test_csv_import_accepts_a_weight_unit(): void
    {
        $csv = implode("\n", [
            'name,type,status,sku,sold_by,weight_unit,regular_price',
            'Rice,simple,published,RICE-Q,weight,quintal,1800',
        ]);

        $this->actingAs($this->user('product_manager'), 'web')
            ->post(route('admin.products.import'), [
                'csv' => UploadedFile::fake()->createWithContent('products.csv', $csv),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('quintal', Product::query()->where('sku', 'RICE-Q')->value('weight_unit'));
    }

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
