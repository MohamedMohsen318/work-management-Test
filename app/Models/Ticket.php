<?php

namespace App\Models;

use App\Enums\TicketStatus;
use App\Models\Traits\HasActivitiesTrait;
use App\Models\Traits\HasMediaTrait;
use App\Models\Traits\HasTranslationsTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    use HasActivitiesTrait;
    use HasMediaTrait;
    use HasTranslationsTrait;

    public const STATUS_OPEN = TicketStatus::Open->value;

    public const STATUS_IN_PROGRESS = TicketStatus::InProgress->value;

    public const STATUS_RESOLVED = TicketStatus::Resolved->value;

    public const STATUS_CLOSED = TicketStatus::Closed->value;

    public const PRIORITY_LOW = 'low';

    public const PRIORITY_MEDIUM = 'medium';

    public const PRIORITY_HIGH = 'high';

    public const PRIORITY_URGENT = 'urgent';

    /**
     * The escape character the search pattern carries itself, because MySQL
     * reads a backslash in a LIKE pattern as an escape and SQLite reads none.
     * ! needs no doubling inside an SQL string.
     */
    private const LIKE_ESCAPE = '!';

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
    public static function statuses(): array
    {
        return TicketStatus::labels();
    }

    /**
     * @return array<string, string>
     */
    public static function priorities(): array
    {
        return [
            self::PRIORITY_LOW => 'منخفضة',
            self::PRIORITY_MEDIUM => 'متوسطة',
            self::PRIORITY_HIGH => 'عالية',
            self::PRIORITY_URGENT => 'عاجلة',
        ];
    }

    public function statusLabel(): string
    {
        return TicketStatus::tryFrom($this->status)?->label() ?? $this->status;
    }

    public function priorityLabel(): string
    {
        return self::priorities()[$this->priority] ?? $this->priority;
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

    /**
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->mayUseTickets()) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->canSeeAllTickets()) {
            return $query;
        }

        return $query->where('assignee_id', $user->id);
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function scopePriority(Builder $query, string $priority): Builder
    {
        return $query->where('priority', $priority);
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function scopeAssignee(Builder $query, int $assigneeId): Builder
    {
        return $query->where('assignee_id', $assigneeId);
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);

        if (str_starts_with($term, '#') && strlen($term) > 1) {
            $term = substr($term, 1);
        }

        $pattern = '%'.$this->escapeLike($term).'%';
        $like = sprintf("title LIKE ? ESCAPE '%s'", self::LIKE_ESCAPE);

        if (ctype_digit($term)) {
            return $query->where(function (Builder $query) use ($term, $like, $pattern) {
                $query->where('number', (int) $term)->orWhereRaw($like, [$pattern]);
            });
        }

        return $query->whereRaw($like, [$pattern]);
    }

    private function escapeLike(string $term): string
    {
        return str_replace(
            [self::LIKE_ESCAPE, '%', '_'],
            [self::LIKE_ESCAPE.self::LIKE_ESCAPE, self::LIKE_ESCAPE.'%', self::LIKE_ESCAPE.'_'],
            $term,
        );
    }
}
