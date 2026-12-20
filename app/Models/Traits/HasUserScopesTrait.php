<?php

namespace App\Models\Traits;

use Illuminate\Database\Eloquent\Builder;

trait HasUserScopesTrait
{
    public function scopeAssignable(Builder $query): Builder
    {
        return $query->whereHas('roles');
    }
}
