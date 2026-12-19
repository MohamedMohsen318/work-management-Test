<?php

namespace App\Models;

use App\Models\Relations\HasActivityRelationsTrait;
use App\Models\Traits\HasActivityLabelsTrait;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    use HasActivityLabelsTrait;
    use HasActivityRelationsTrait;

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
     * The log is history: a row that is written is never changed and never
     * removed, whoever calls.
     */
    protected static function booted(): void
    {
        static::updating(fn (): bool => false);

        static::deleting(fn (): bool => false);
    }
}
