<?php

namespace App\Models;

use App\Traits\HasRolesTrait;
use App\Traits\HasTicketPermissionsTrait;
use App\Traits\HasUserScopesTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory;
    use HasRolesTrait;
    use HasTicketPermissionsTrait;
    use HasUserScopesTrait;
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'locale',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
