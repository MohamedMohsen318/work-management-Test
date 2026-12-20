<?php

namespace App\Models;

use App\Traits\HasRoleNamesTrait;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasRoleNamesTrait;

    protected $fillable = [
        'name',
        'label',
    ];
}
