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

    public const UPDATED_AT = null;

    protected $fillable = [
        'actor_id',
        'actor_name',
        'event',
        'old_value',
        'new_value',
        'note',
    ];

    protected static function booted(): void
    {
        static::updating(fn (): bool => false);

        static::deleting(fn (): bool => false);
    }
}
