<?php

namespace App\Models\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait HasUserScopesTrait
{
    public function scopeAssignable(Builder $query): Builder
    {
        return $query->whereHas('roles');
    }
}
