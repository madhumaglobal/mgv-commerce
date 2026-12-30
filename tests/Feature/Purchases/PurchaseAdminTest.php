<?php

namespace Tests\Feature\Purchases;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Auth\Models\Permission;
use App\Core\Auth\Models\Role;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Contracts\InventoryAdjustmentContract;
use App\Modules\Inventory\Contracts\InventoryStockContract;
use App\Modules\Purchases\Enums\PurchaseStatus;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PurchaseAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_purchase_adds_stock_and_updates_the_cost_price(): void
    {
        $variant = $this->variant();
        $supplier = Supplier::factory()->create(['name' => 'Jaipur Traders']);

        $response = $this->actingAs($this->buyer(), 'web')
            ->post(route('admin.purchases.store'), $this->purchase($variant, 12, '5.50', [
                'supplier_id' => $supplier->id,
                'reference' => 'BILL-7',
                'update_cost' => '1',
            ]));

        $purchase = Purchase::query()->sole();
        $response->assertRedirect(route('admin.purchases.show', $purchase));
        $this->assertSame('66.0000', $purchase->total);
        $this->assertSame('5.5000', $variant->fresh()->cost_price);
        $this->assertSame('12.000', $this->stockOf($variant));
        $this->assertDatabaseHas('inventory_movements', ['reason' => 'Purchase '.$purchase->number, 'on_hand_delta' => 12]);

        $this->get(route('admin.purchases.show', $purchase))->assertOk()->assertSee('Jaipur Traders')->assertSee('66.00');
        $this->get(route('admin.purchases.index', ['q' => 'BILL-7']))->assertOk()->assertSee($purchase->number);
    }

    public function test_cost_price_is_kept_when_not_asked_to_update_it(): void
    {
        $variant = $this->variant();

        $this->actingAs($this->buyer(), 'web')->post(route('admin.purchases.store'), $this->purchase($variant, 1, '5.50'));

        $this->assertSame('8.5000', $variant->fresh()->cost_price);
    }

    public function test_submitting_the_same_purchase_twice_adds_stock_once(): void
    {
        $variant = $this->variant();
        $buyer = $this->buyer();
        $purchase = $this->purchase($variant, 5, '2');

        $this->actingAs($buyer, 'web')->post(route('admin.purchases.store'), $purchase);
        $this->actingAs($buyer, 'web')->post(route('admin.purchases.store'), $purchase)->assertRedirect();

        $this->assertDatabaseCount('purchases', 1);
        $this->assertSame('5.000', $this->stockOf($variant));
    }

    public function test_cancelling_a_purchase_removes_its_stock_once(): void
    {
        $variant = $this->variant();
        $buyer = $this->buyer();
        app(InventoryAdjustmentContract::class)->adjust($variant, ['absolute' => 3, 'reason' => 'Opening stock']);
        $this->actingAs($buyer, 'web')->post(route('admin.purchases.store'), $this->purchase($variant, 5, '2'));
        $purchase = Purchase::query()->sole();

        $this->actingAs($buyer, 'web')->post(route('admin.purchases.cancel', $purchase))->assertSessionHasNoErrors();
        $this->actingAs($buyer, 'web')->post(route('admin.purchases.cancel', $purchase));

        $this->assertSame(PurchaseStatus::Cancelled, $purchase->fresh()->status);
        $this->assertSame('3.000', $this->stockOf($variant));
    }

    public function test_purchase_cannot_be_cancelled_after_its_stock_is_sold(): void
    {
        $variant = $this->variant();
        $buyer = $this->buyer();
        $this->actingAs($buyer, 'web')->post(route('admin.purchases.store'), $this->purchase($variant, 5, '2'));
        app(InventoryAdjustmentContract::class)->adjust($variant, ['delta' => -1, 'reason' => 'Sold']);
        $purchase = Purchase::query()->sole();

        $this->actingAs($buyer, 'web')->post(route('admin.purchases.cancel', $purchase))->assertSessionHasErrors('cancel');

        $this->assertSame(PurchaseStatus::Received, $purchase->fresh()->status);
        $this->assertSame('4.000', $this->stockOf($variant));
    }

    public function test_invalid_purchase_is_rejected_without_changing_stock(): void
    {
        $variant = $this->variant();

        $this->actingAs($this->buyer(), 'web')
            ->post(route('admin.purchases.store'), $this->purchase($variant, 0, '-1', [
                'supplier_id' => Supplier::factory()->inactive()->create()->id,
                'purchased_on' => now()->addDays(3)->toDateString(),
            ]))
            ->assertSessionHasErrors(['supplier_id', 'purchased_on', 'items.0.quantity', 'items.0.unit_cost']);

        $this->assertDatabaseCount('purchases', 0);
        $this->assertNull($this->stockOf($variant));
    }

    public function test_supplier_can_be_added_and_deactivated(): void
    {
        $buyer = $this->buyer();

        $this->actingAs($buyer, 'web')
            ->post(route('admin.suppliers.store'), ['name' => 'Surat Textiles', 'is_active' => '1'])
            ->assertRedirect(route('admin.suppliers.index'));
        $supplier = Supplier::query()->sole();
        $this->assertTrue($supplier->is_active);

        $this->actingAs($buyer, 'web')->put(route('admin.suppliers.update', $supplier), ['name' => 'Surat Textiles']);
        $this->assertFalse($supplier->fresh()->is_active);

        $this->actingAs($buyer, 'web')->get(route('admin.suppliers.index'))->assertOk()->assertSee('Surat Textiles');
        $this->actingAs($buyer, 'web')->get(route('admin.purchases.create'))->assertOk()->assertDontSee('Surat Textiles');
    }

    public function test_users_without_purchase_permission_are_forbidden(): void
    {
        $user = $this->buyer('order_manager');

        $this->actingAs($user, 'web')->get(route('admin.purchases.index'))->assertForbidden();
        $this->actingAs($user, 'web')->post(route('admin.purchases.store'), $this->purchase($this->variant(), 1, '1'))->assertForbidden();
        $this->actingAs($user, 'web')->get(route('admin.suppliers.create'))->assertForbidden();
    }

    public function test_upgrade_grants_purchase_permissions_without_resetting_customised_roles(): void
    {
        Permission::query()->whereIn('name', ['purchases.view', 'purchases.manage'])->get()->each->delete();
        $owner = Role::query()->where('slug', 'store_owner')->sole();
        $owner->permissions()->detach(Permission::query()->where('name', 'themes.manage')->sole());

        (require app_path('Modules/Purchases/Database/Migrations/2026_12_28_110100_grant_purchase_permissions.php'))->up();

        $names = $owner->permissions()->pluck('name');
        $this->assertContains('purchases.manage', $names);
        $this->assertNotContains('themes.manage', $names);
    }

    private function buyer(string $role = 'inventory_manager'): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function variant(): ProductVariant
    {
        return Product::factory()->published()->create()->variants()->firstOrFail();
    }

    private function stockOf(ProductVariant $variant): ?string
    {
        return app(InventoryStockContract::class)->availableQuantity($variant);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function purchase(ProductVariant $variant, int $quantity, string $unitCost, array $overrides = []): array
    {
        return [
            'entry_key' => (string) Str::ulid(),
            'purchased_on' => now()->toDateString(),
            'items' => [['variant_id' => $variant->id, 'quantity' => $quantity, 'unit_cost' => $unitCost]],
            ...$overrides,
        ];
    }
}
