<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    public const ADMIN = 'admin';

    public const PROJECT_MANAGER = 'project_manager';

    public const MEMBER = 'member';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'label',
    ];
}
