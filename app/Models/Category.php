<?php

namespace App\Models;

use App\Models\Traits\HasTranslationsTrait;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasTranslationsTrait;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
    ];
}
