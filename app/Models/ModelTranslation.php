<?php

namespace App\Models;

use App\Models\Traits\HasTranslationContentTrait;
use Illuminate\Database\Eloquent\Model;

class ModelTranslation extends Model
{
    use HasTranslationContentTrait;

    /**
     * The owner writes model_id and model_type through the relation, so they are
     * not fillable: a caller could otherwise point a translation at another
     * record.
     *
     * @var list<string>
     */
    protected $fillable = [
        'locale',
        'content',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'content' => 'array',
        ];
    }
}
