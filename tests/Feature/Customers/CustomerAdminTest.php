<?php

namespace Tests\Feature\Customers;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Models\CustomerGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_can_search_filter_and_manage_customers_and_groups(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('store_owner');

        $group = CustomerGroup::factory()->create(['name' => 'VIP', 'code' => 'vip']);
        $customer = Customer::factory()->create([
            'name' => 'Amit Buyer',
            'email' => 'amit-buyer@example.com',
            'is_active' => true,
        ]);
        $customer->groups()->attach($group->id);
        Customer::factory()->inactive()->create(['name' => 'Inactive Person', 'email' => 'inactive@example.com']);

        $this->actingAs($admin, 'web')
            ->get(route('admin.customers.index', [
                'q' => 'amit-buyer',
                'status' => 'active',
                'group_id' => $group->id,
                'verified' => 'yes',
            ]))
            ->assertOk()
            ->assertSee('Amit Buyer')
            ->assertDontSee('Inactive Person');

        $this->actingAs($admin, 'web')
            ->post(route('admin.customers.groups.store'), [
                'name' => 'Wholesale',
                'code' => 'wholesale',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('customer_groups', ['code' => 'wholesale']);

        $this->actingAs($admin, 'web')
            ->post(route('admin.customers.store'), [
                'name' => 'Manual Customer',
                'email' => 'manual@example.com',
                'password' => 'Password12345',
                'password_confirmation' => 'Password12345',
                'is_active' => '1',
                'mark_verified' => '1',
                'group_ids' => [$group->id],
            ])
            ->assertRedirect();

        $created = Customer::query()->where('email', 'manual@example.com')->firstOrFail();
        $this->assertTrue($created->groups->contains('id', $group->id));

        $this->actingAs($admin, 'web')
            ->get(route('admin.customers.show', $created))
            ->assertOk()
            ->assertSee('Manual Customer');

        $this->actingAs($admin, 'web')
            ->delete(route('admin.customers.destroy', $created))
            ->assertRedirect(route('admin.customers.index'));

        $this->assertSoftDeleted('customers', ['id' => $created->id]);
    }

    public function test_admin_cannot_create_two_customers_with_the_same_mobile(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('store_owner');
        Customer::factory()->create(['phone' => '98111 22334']);

        $this->actingAs($admin, 'web')
            ->from(route('admin.customers.create'))
            ->post(route('admin.customers.store'), [
                'name' => 'Duplicate Mobile',
                'email' => 'duplicate-mobile@example.com',
                'phone' => '+91 98111 22334',
                'password' => 'Password12345',
                'password_confirmation' => 'Password12345',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.customers.create'))
            ->assertSessionHasErrors(['phone' => 'A customer with this mobile number already exists.']);

        $this->assertDatabaseMissing('customers', ['email' => 'duplicate-mobile@example.com']);
    }

    public function test_customer_support_cannot_manage_without_permission_gap(): void
    {
        $user = User::factory()->create();
        $user->assignRole('order_manager');

        $this->actingAs($user, 'web')
            ->get(route('admin.customers.index'))
            ->assertOk();

        $this->actingAs($user, 'web')
            ->get(route('admin.customers.create'))
            ->assertForbidden();
    }
}
