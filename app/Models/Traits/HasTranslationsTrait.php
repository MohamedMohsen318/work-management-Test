<?php

namespace App\Models\Traits;

use App\Models\ModelTranslation;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasTranslationsTrait
{
    /**
     * @return MorphMany<ModelTranslation, $this>
     */
    public function translations(): MorphMany
    {
        return $this->morphMany(ModelTranslation::class, 'model');
    }

    public function translation(string $locale): ?ModelTranslation
    {
        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations()->where('locale', $locale)->first();
    }

    public function translationValue(string $field, string $locale): ?string
    {
        return $this->translation($locale)?->contentFor($field);
    }

    public function translated(string $field, ?string $locale = null): mixed
    {
        $locale ??= app()->getLocale();

        return $this->translationValue($field, $locale)
            ?? $this->translationValue($field, (string) config('app.fallback_locale'))
            ?? $this->getAttribute($field);
    }

    public function setTranslation(string $locale, array $fields): ModelTranslation
    {
        $translation = $this->translations()->updateOrCreate(
            ['locale' => $locale],
            ['content' => array_filter($fields, fn (?string $value): bool => $value !== null && $value !== '')],
        );

        $this->unsetRelation('translations');

        return $translation;
    }
}
