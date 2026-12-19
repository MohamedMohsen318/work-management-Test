<?php

namespace App\Models;

use App\Models\Relations\HasTicketRelationsTrait;
use App\Models\Traits\HasActivitiesTrait;
use App\Models\Traits\HasMediaTrait;
use App\Models\Traits\HasTicketScopesTrait;
use App\Models\Traits\HasTranslationsTrait;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasActivitiesTrait;
    use HasMediaTrait;
    use HasTicketRelationsTrait;
    use HasTicketScopesTrait;
    use HasTranslationsTrait;

    /**
     * @var list<string>
     */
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

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
        ];
    }
}
