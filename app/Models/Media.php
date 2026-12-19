<?php

namespace App\Models;

use App\Enums\MediaType;
use App\Models\Traits\HasStoredFileTrait;
use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    use HasStoredFileTrait;

    /**
     * The owner writes model_id and model_type through the relation, so they are
     * not fillable: a caller could otherwise point a row at another record.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'type',
        'file',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MediaType::class,
        ];
    }
}
