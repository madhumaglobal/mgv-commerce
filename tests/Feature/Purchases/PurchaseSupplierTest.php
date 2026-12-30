<?php

namespace Tests\Feature\Purchases;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PurchaseSupplierTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_purchase_page_offers_supplier_details_and_suppliers_without_a_mobile(): void
    {
        Supplier::factory()->create(['name' => 'Jaipur Traders', 'phone' => '9876543210']);
        Supplier::factory()->create(['name' => 'Local Market', 'phone' => null]);

        $this->actingAs($this->buyer(), 'web')
            ->get(route('admin.purchases.create'))
            ->assertOk()
            ->assertSee(route('admin.purchases.supplier'), false)
            ->assertSee('name="supplier_phone"', false)
            ->assertSee('name="supplier_name"', false)
            ->assertSee('Local Market')
            ->assertDontSee('Jaipur Traders');
    }

    public function test_lookup_returns_the_supplier_saved_with_the_mobile_number(): void
    {
        $supplier = Supplier::factory()->create([
            'name' => 'Jaipur Traders',
            'phone' => '+91 98765 43210',
            'email' => 'sales@jaipur.test',
            'tax_number' => 'GST123',
            'address' => 'MI Road, Jaipur',
        ]);
        $this->actingAs($this->buyer(), 'web');

        $this->getJson(route('admin.purchases.supplier', ['phone' => '9876543210']))
            ->assertOk()
            ->assertJsonPath('data.id', $supplier->id)
            ->assertJsonPath('data.name', 'Jaipur Traders')
            ->assertJsonPath('data.email', 'sales@jaipur.test')
            ->assertJsonPath('data.tax_number', 'GST123')
            ->assertJsonPath('data.address', 'MI Road, Jaipur');

        $this->getJson(route('admin.purchases.supplier', ['phone' => '9000000000']))
            ->assertOk()
            ->assertJsonPath('data', null);

        $this->getJson(route('admin.purchases.supplier', ['phone' => '123']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone' => 'Enter a valid mobile number.']);
    }

    public function test_lookup_is_forbidden_without_purchase_permission(): void
    {
        $this->actingAs($this->buyer('order_manager'), 'web')
            ->getJson(route('admin.purchases.supplier', ['phone' => '9876543210']))
            ->assertForbidden();
    }

    public function test_purchase_with_a_known_mobile_attaches_that_supplier(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Jaipur Traders', 'phone' => '9876543210']);

        $this->actingAs($this->buyer(), 'web')
            ->post(route('admin.purchases.store'), $this->purchase(['supplier_phone' => '09876543210']))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $purchase = Purchase::query()->sole();
        $this->assertSame($supplier->id, $purchase->supplier_id);
        $this->assertSame('Jaipur Traders', $purchase->supplier_name);
        $this->assertDatabaseCount('suppliers', 1);
    }

    public function test_purchase_with_a_new_mobile_creates_the_supplier(): void
    {
        $payload = $this->purchase([
            'supplier_phone' => '9123456780',
            'supplier_name' => 'Surat Textiles',
            'supplier_email' => 'Orders@Surat.test',
            'supplier_tax_number' => 'GST999',
            'supplier_address' => 'Ring Road, Surat',
        ]);

        $this->actingAs($this->buyer(), 'web')
            ->post(route('admin.purchases.store'), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->post(route('admin.purchases.store'), $payload)->assertRedirect();

        $supplier = Supplier::query()->sole();
        $this->assertSame('Surat Textiles', $supplier->name);
        $this->assertSame('9123456780', $supplier->phone);
        $this->assertSame('orders@surat.test', $supplier->email);
        $this->assertSame('GST999', $supplier->tax_number);
        $this->assertSame('Ring Road, Surat', $supplier->address);
        $this->assertTrue($supplier->is_active);
        $this->assertSame($supplier->id, Purchase::query()->sole()->supplier_id);
    }

    public function test_purchase_without_supplier_details_creates_no_supplier(): void
    {
        $this->actingAs($this->buyer(), 'web')
            ->post(route('admin.purchases.store'), $this->purchase(['supplier_phone' => '', 'supplier_name' => '']))
            ->assertSessionHasNoErrors();

        $this->assertNull(Purchase::query()->sole()->supplier_id);
        $this->assertDatabaseCount('suppliers', 0);
    }

    public function test_new_supplier_details_require_a_name_and_a_mobile_number(): void
    {
        $this->actingAs($this->buyer(), 'web');

        $this->post(route('admin.purchases.store'), $this->purchase(['supplier_phone' => '9123456780']))
            ->assertSessionHasErrors(['supplier_name' => 'The supplier name field is required.']);

        $this->post(route('admin.purchases.store'), $this->purchase(['supplier_name' => 'Surat Textiles']))
            ->assertSessionHasErrors(['supplier_phone' => 'The supplier mobile number field is required.']);

        $this->post(route('admin.purchases.store'), $this->purchase(['supplier_phone' => '12']))
            ->assertSessionHasErrors(['supplier_phone' => 'Enter a valid mobile number.'])
            ->assertSessionDoesntHaveErrors('supplier_name');

        $this->assertDatabaseCount('suppliers', 0);
        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_inactive_supplier_cannot_be_used_by_mobile_number(): void
    {
        Supplier::factory()->inactive()->create(['name' => 'Closed Co', 'phone' => '9123456780']);

        $this->actingAs($this->buyer(), 'web')
            ->post(route('admin.purchases.store'), $this->purchase(['supplier_phone' => '9123456780']))
            ->assertSessionHasErrors(['supplier_phone' => 'Closed Co is inactive. Activate this supplier or use another one.']);

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_failed_purchase_does_not_leave_a_new_supplier(): void
    {
        $payload = $this->purchase(['supplier_phone' => '9123456780', 'supplier_name' => 'Surat Textiles']);
        $payload['items'][0]['quantity'] = '1.5';

        $this->actingAs($this->buyer(), 'web')
            ->post(route('admin.purchases.store'), $payload)
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('suppliers', 0);
    }

    public function test_supplier_mobile_numbers_are_unique(): void
    {
        $supplier = Supplier::factory()->create(['phone' => '9876543210']);
        $this->actingAs($this->buyer(), 'web');

        $this->post(route('admin.suppliers.store'), ['name' => 'Copy', 'phone' => '+91-98765-43210', 'is_active' => '1'])
            ->assertSessionHasErrors(['phone' => 'A supplier with this mobile number already exists.']);

        $this->put(route('admin.suppliers.update', $supplier), ['name' => 'Renamed', 'phone' => '98765 43210', 'is_active' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('suppliers', 1);
    }

    private function buyer(string $role = 'inventory_manager'): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $supplier
     * @return array<string, mixed>
     */
    private function purchase(array $supplier): array
    {
        $variant = Product::factory()->published()->create()->variants()->firstOrFail();

        return [
            'entry_key' => (string) Str::ulid(),
            'purchased_on' => now()->toDateString(),
            'items' => [['variant_id' => $variant->id, 'quantity' => 2, 'unit_cost' => '5']],
            ...$supplier,
        ];
    }
}
