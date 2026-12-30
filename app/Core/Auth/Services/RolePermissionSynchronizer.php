<?php

namespace App\Core\Auth\Services;

use App\Core\Auth\Models\Permission;
use App\Core\Auth\Models\Role;

class RolePermissionSynchronizer
{
    /**
     * Sync permissions and system roles from config/mgv_permissions.php.
     */
    public function sync(): void
    {
        $permissionIds = [];

        foreach (config('mgv_permissions.permissions', []) as $name => $description) {
            $permission = Permission::query()->updateOrCreate(
                ['name' => $name],
                ['description' => $description]
            );
            $permissionIds[$name] = $permission->id;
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
                $role->permissions()->sync(array_values($permissionIds));

                continue;
            }

            $ids = collect($permissions)
                ->map(fn (string $name) => $permissionIds[$name] ?? null)
                ->filter()
                ->values()
                ->all();

            $role->permissions()->sync($ids);
        }
    }
}
