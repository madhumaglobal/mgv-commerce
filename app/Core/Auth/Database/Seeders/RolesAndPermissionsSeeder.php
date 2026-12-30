<?php

namespace App\Core\Auth\Database\Seeders;

use App\Core\Auth\Models\Permission;
use App\Core\Auth\Models\Role;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permissionCatalog = config('mgv_permissions.permissions', []);
        $allPermissionNames = array_keys($permissionCatalog);

        foreach ($permissionCatalog as $name => $description) {
            Permission::query()->updateOrCreate(
                ['name' => $name],
                ['description' => $description]
            );
        }

        foreach (config('mgv_permissions.roles', []) as $slug => $definition) {
            $role = Role::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $definition['name'],
                    'description' => $definition['description'] ?? null,
                    'is_system' => true,
                ]
            );

            $permissions = $definition['permissions'] ?? [];

            if (in_array('*', $permissions, true)) {
                $permissions = $allPermissionNames;
            }

            $role->syncPermissions($permissions);
        }
    }
}
