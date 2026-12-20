<?php

namespace App\Models\Traits;

use App\Models\Role;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

trait HasRolesTrait
{
    private ?array $cachedRoleNames = null;

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    public function roleNames(): array
    {
        return $this->cachedRoleNames ??= $this->readRoleNames();
    }

    private function readRoleNames(): array
    {
        if (! $this->relationLoaded('roles')) {
            $this->load('roles');
        }

        return $this->roles->map(static fn (Role $role): string => $role->name)->all();
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roleNames(), true);
    }

    public function hasAnyRole(array $roles): bool
    {
        return array_intersect($roles, $this->roleNames()) !== [];
    }

    public function assignRole(string $role): void
    {
        $this->roles()->syncWithoutDetaching(
            Role::where('name', $role)->firstOrFail()
        );

        $this->cachedRoleNames = null;
        $this->unsetRelation('roles');
    }
}
