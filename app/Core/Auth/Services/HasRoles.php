<?php

namespace App\Core\Auth\Services;

use App\Core\Auth\Models\Role;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

trait HasRoles
{
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function assignRole(string|Role ...$roles): void
    {
        $ids = collect($roles)->map(function (string|Role $role) {
            if ($role instanceof Role) {
                return $role->id;
            }

            return (int) Role::query()->where('slug', $role)->firstOrFail()->id;
        });

        $this->roles()->syncWithoutDetaching($ids->all());
        $this->unsetRelation('roles');
    }

    public function removeRole(string|Role $role): void
    {
        $id = $role instanceof Role
            ? $role->id
            : Role::query()->where('slug', $role)->value('id');

        if ($id) {
            $this->roles()->detach($id);
            $this->unsetRelation('roles');
        }
    }

    public function syncRoles(array $roleSlugs): void
    {
        $ids = Role::query()->whereIn('slug', $roleSlugs)->pluck('id');
        $this->roles()->sync($ids);
        $this->unsetRelation('roles');
    }

    public function hasRole(string ...$slugs): bool
    {
        return $this->roles->whereIn('slug', $slugs)->isNotEmpty();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    /**
     * @return Collection<int, string>
     */
    public function permissionNames(): Collection
    {
        $this->loadMissing('roles.permissions');

        return $this->roles
            ->flatMap(fn (Role $role) => $role->permissions->pluck('name'))
            ->unique()
            ->values();
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->permissionNames()->contains($permission);
    }

    public function hasAnyPermission(string ...$permissions): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $owned = $this->permissionNames();

        foreach ($permissions as $permission) {
            if ($owned->contains($permission)) {
                return true;
            }
        }

        return false;
    }
}
