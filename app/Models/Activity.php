<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Activity extends Model
{
    public const EVENT_CREATED = 'created';

    /**
     * A row is written once and never changed, so there is no updated_at column.
     */
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'actor_id',
        'actor_name',
        'event',
        'old_value',
        'new_value',
        'note',
    ];

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function eventLabel(): string
    {
        return match ($this->event) {
            self::EVENT_CREATED => 'أُنشئت التذكرة',
            default => $this->event,
        };
    }

    /**
     * The log is history: a row that is written is never changed and never
     * removed, whoever calls.
     */
    protected static function booted(): void
    {
        static::updating(fn (): bool => false);

        static::deleting(fn (): bool => false);
    }
}
