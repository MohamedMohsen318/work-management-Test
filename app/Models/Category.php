<?php

namespace App\Models;

use App\Traits\HasTranslationsTrait;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasTranslationsTrait;

    protected $fillable = [
        'name',
    ];
}
