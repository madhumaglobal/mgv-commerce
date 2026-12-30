<?php

namespace App\Core\Auth\Policies;

use App\Core\Auth\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('roles.view');
    }

    public function view(User $actor, Role $role): bool
    {
        return $actor->can('roles.view');
    }

    public function update(User $actor, Role $role): bool
    {
        return $actor->can('roles.manage');
    }

    public function managePermissions(User $actor, Role $role): bool
    {
        return $actor->can('roles.manage');
    }
}
