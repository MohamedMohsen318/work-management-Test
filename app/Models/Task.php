<?php

namespace App\Models;

use App\Traits\HasTaskRelationsTrait;
use App\Traits\IsOverdueTrait;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasTaskRelationsTrait;
    use IsOverdueTrait;

    protected $fillable = [
        'title',
        'status',
        'assignee_id',
        'due_date',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
        ];
    }
}
