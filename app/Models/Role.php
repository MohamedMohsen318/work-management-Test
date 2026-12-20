<?php

namespace App\Models;

use App\Models\Traits\HasRoleNamesTrait;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasRoleNamesTrait;

    protected $fillable = [
        'name',
        'label',
    ];
}
