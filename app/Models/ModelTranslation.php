<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ModelTranslation extends Model
{
    /**
     * The owner writes model_id and model_type through the relation, so they are
     * not fillable: a caller could otherwise point a translation at another
     * record.
     *
     * @var list<string>
     */
    protected $fillable = [
        'locale',
        'content',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'content' => 'array',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * One translated field, or null when this locale does not carry it.
     */
    public function contentFor(string $field): ?string
    {
        $content = $this->getAttribute('content');
        $value = is_array($content) ? ($content[$field] ?? null) : null;

        return is_string($value) ? $value : null;
    }
}
