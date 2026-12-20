<?php

namespace App\Models;

use App\Models\Traits\HasTranslationContentTrait;
use Illuminate\Database\Eloquent\Model;

class ModelTranslation extends Model
{
    use HasTranslationContentTrait;

    protected $fillable = [
        'locale',
        'content',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
        ];
    }
}
