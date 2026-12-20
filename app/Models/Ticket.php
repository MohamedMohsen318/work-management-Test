<?php

namespace App\Models;

use App\Traits\HasActivitiesTrait;
use App\Traits\HasCommentsTrait;
use App\Traits\HasMediaTrait;
use App\Traits\HasTasksTrait;
use App\Traits\HasTicketRelationsTrait;
use App\Traits\HasTicketScopesTrait;
use App\Traits\HasTranslationsTrait;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasActivitiesTrait;
    use HasCommentsTrait;
    use HasMediaTrait;
    use HasTasksTrait;
    use HasTicketRelationsTrait;
    use HasTicketScopesTrait;
    use HasTranslationsTrait;

    protected $fillable = [
        'number',
        'title',
        'description',
        'category_id',
        'status',
        'priority',
        'assignee_id',
        'due_date',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
        ];
    }
}
