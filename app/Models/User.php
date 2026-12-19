<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @var array<int, string>|null
     */
    private ?array $cachedRoleNames = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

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

    /**
     * Who may see every ticket, not only the ones assigned to them.
     */
    public function canSeeAllTickets(): bool
    {
        return $this->hasAnyRole([Role::ADMIN, Role::PROJECT_MANAGER]);
    }

    /**
     * Who may choose the assignee of a ticket.
     */
    public function canAssignTickets(): bool
    {
        return $this->hasAnyRole([Role::ADMIN, Role::PROJECT_MANAGER]);
    }

    /**
     * Who may narrow the ticket list by assignee.
     */
    public function canFilterByAssignee(): bool
    {
        return $this->hasAnyRole([Role::ADMIN, Role::PROJECT_MANAGER]);
    }

    /**
     * Who may use the ticket side at all. An account with none of the three
     * roles is not a member of the team, so no ticket reaches it, not even one
     * that names it as the assignee.
     */
    public function mayUseTickets(): bool
    {
        return $this->hasAnyRole([Role::ADMIN, Role::PROJECT_MANAGER, Role::MEMBER]);
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeAssignable(Builder $query): Builder
    {
        return $query->whereHas('roles');
    }
}
