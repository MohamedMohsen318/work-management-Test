<?php

namespace App\Models\Traits;

use App\Models\Role;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

trait HasRolesTrait
{
    /**
     * @var array<int, string>|null
     */
    private ?array $cachedRoleNames = null;

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    /**
     * @return array<int, string>
     */
    public function roleNames(): array
    {
        return $this->cachedRoleNames ??= $this->readRoleNames();
    }

    /**
     * A page that reads the roles relation has the rows in memory already, so
     * the names come from there and the same rows are not read twice.
     *
     * @return array<int, string>
     */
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

    /**
     * @param  array<int, string>  $roles
     */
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
