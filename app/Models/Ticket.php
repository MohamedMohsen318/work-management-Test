<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Traits\HasActivitiesTrait;
use App\Models\Traits\HasMediaTrait;
use App\Models\Traits\HasTicketScopesTrait;
use App\Models\Traits\HasTranslationsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    use HasActivitiesTrait;
    use HasMediaTrait;
    use HasTicketScopesTrait;
    use HasTranslationsTrait;

    public const STATUS_OPEN = TicketStatus::Open->value;

    public const STATUS_IN_PROGRESS = TicketStatus::InProgress->value;

    public const STATUS_RESOLVED = TicketStatus::Resolved->value;

    public const STATUS_CLOSED = TicketStatus::Closed->value;

    public const PRIORITY_LOW = TicketPriority::Low->value;

    public const PRIORITY_MEDIUM = TicketPriority::Medium->value;

    public const PRIORITY_HIGH = TicketPriority::High->value;

    public const PRIORITY_URGENT = TicketPriority::Urgent->value;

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

    /**
     * @return array<string, string>
     */
    public static function priorities(): array
    {
        return TicketPriority::labels();
    }

    public function statusLabel(): string
    {
        return TicketStatus::tryFrom($this->status)?->label() ?? $this->status;
    }

    public function priorityLabel(): string
    {
        return TicketPriority::tryFrom($this->priority)?->label() ?? $this->priority;
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
