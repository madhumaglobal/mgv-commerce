<?php

namespace App\Core\Auth\Services;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

class PermissionRegistrar
{
    public function register(): void
    {
        Gate::before(function ($user, string $ability) {
            if ($user instanceof User && $user->isSuperAdmin()) {
                return true;
            }

            return null;
        });

        foreach (array_keys(config('mgv_permissions.permissions', [])) as $permission) {
            Gate::define($permission, function ($user) use ($permission) {
                return $user instanceof User && $user->hasPermission($permission);
            });
        }
    }
}
