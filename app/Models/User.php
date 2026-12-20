<?php

namespace App\Models;

use App\Models\Traits\HasRolesTrait;
use App\Models\Traits\HasTicketPermissionsTrait;
use App\Models\Traits\HasUserScopesTrait;
use Database\Factories\UserFactory;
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
