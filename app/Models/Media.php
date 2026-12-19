<?php

namespace App\Models;

use App\Enums\MediaType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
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

    /**
     * The disk the files live on, so a test can fake it and a deployment can
     * move it without touching code.
     */
    public static function disk(): string
    {
        return (string) config('media.disk');
    }

    public function url(): ?string
    {
        return Storage::disk(self::disk())->url((string) $this->file);
    }
}
