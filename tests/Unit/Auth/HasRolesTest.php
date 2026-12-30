<?php

namespace Tests\Unit\Auth;

use App\Core\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HasRolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_sync_roles_replaces_existing_assignments(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager', 'inventory_manager');

        $user->syncRoles(['order_manager']);

        $this->assertTrue($user->fresh()->hasRole('order_manager'));
        $this->assertFalse($user->fresh()->hasRole('product_manager'));
        $this->assertFalse($user->fresh()->hasRole('inventory_manager'));
    }

    public function test_multiple_roles_merge_permissions(): void
    {
        $user = User::factory()->create();
        $user->assignRole('product_manager', 'order_manager');

        $this->assertTrue($user->can('products.manage'));
        $this->assertTrue($user->can('orders.refund'));
    }
}
