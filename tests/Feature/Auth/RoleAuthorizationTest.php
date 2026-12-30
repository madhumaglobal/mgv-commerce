<?php

namespace Tests\Feature\Auth;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Core\Auth\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_roles_can_be_assigned_and_grant_permissions(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager');

        $this->assertTrue($user->hasRole('product_manager'));
        $this->assertTrue($user->can('products.manage'));
        $this->assertTrue($user->can('admin.access'));
        $this->assertFalse($user->can('orders.refund'));
        $this->assertFalse($user->can('users.assign-roles'));
    }

    public function test_super_admin_bypasses_permission_checks(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        $this->assertTrue($user->can('orders.refund'));
        $this->assertTrue($user->can('roles.manage'));
        $this->assertTrue($user->can('users.assign-roles'));
    }

    public function test_unauthorized_user_cannot_assign_roles(): void
    {
        $actor = User::factory()->create();
        $actor->assignRole('product_manager');

        $target = User::factory()->create();

        $this->actingAs($actor, 'web')
            ->put(route('admin.users.roles.update', $target), [
                'roles' => ['order_manager'],
            ])
            ->assertForbidden();

        $this->assertFalse($target->fresh()->hasRole('order_manager'));
    }

    public function test_authorized_user_can_assign_roles(): void
    {
        $actor = User::factory()->create();
        $actor->assignRole('store_owner');

        $target = User::factory()->create();

        $this->actingAs($actor, 'web')
            ->put(route('admin.users.roles.update', $target), [
                'roles' => ['inventory_manager'],
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertTrue($target->fresh()->hasRole('inventory_manager'));
    }

    public function test_product_manager_cannot_manage_role_permissions(): void
    {
        $actor = User::factory()->create();
        $actor->assignRole('product_manager');

        $role = Role::query()->where('slug', 'order_manager')->firstOrFail();

        $this->actingAs($actor, 'web')
            ->put(route('admin.roles.update', $role), [
                'name' => $role->name,
                'permissions' => ['orders.refund'],
            ])
            ->assertForbidden();
    }

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
    }
}
