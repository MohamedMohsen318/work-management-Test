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

    public function translatedLabel(): string
    {
        $key = 'roles.'.$this->name;
        $label = __($key);

        return is_string($label) && $label !== $key ? $label : (string) $this->label;
    }
}
