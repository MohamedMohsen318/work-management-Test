<?php

namespace App\Models\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait HasUserScopesTrait
{
    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeAssignable(Builder $query): Builder
    {
        return $query->whereHas('roles');
    }
}
