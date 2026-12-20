<?php

namespace App\Models;

use App\Enums\MediaType;
use App\Models\Traits\HasStoredFileTrait;
use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    use HasStoredFileTrait;

    protected $fillable = [
        'name',
        'type',
        'file',
    ];

    protected function casts(): array
    {
        return [
            'type' => MediaType::class,
        ];
    }
}
