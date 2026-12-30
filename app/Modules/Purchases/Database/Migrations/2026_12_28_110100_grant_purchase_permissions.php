<?php

use App\Core\Auth\Models\Permission;
use App\Core\Auth\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    private const PERMISSIONS = ['purchases.view', 'purchases.manage'];

    /**
     * Adds the new permissions to existing stores without resetting customised roles.
     * New installs have no roles yet and receive them from RolesAndPermissionsSeeder.
     */
    public function up(): void
    {
        $roles = Role::query()
            ->whereIn('slug', ['super_admin', 'store_owner', 'store_manager', 'inventory_manager'])
            ->get();

        if ($roles->isEmpty()) {
            return;
        }

        $ids = collect(self::PERMISSIONS)->map(fn (string $name) => Permission::query()->firstOrCreate(
            ['name' => $name],
            ['description' => config('mgv_permissions.permissions')[$name] ?? $name],
        )->id);

        $roles->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching($ids->all()));
    }

    public function down(): void
    {
        Permission::query()->whereIn('name', self::PERMISSIONS)->get()->each->delete();
    }
};
