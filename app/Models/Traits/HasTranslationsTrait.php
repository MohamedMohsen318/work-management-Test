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

    /**
     * The row for one locale, read from the loaded relation first so a page asks
     * for the same rows once.
     */
    public function translation(string $locale): ?ModelTranslation
    {
        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations()->where('locale', $locale)->first();
    }

    /**
     * One field in one locale, or null when that locale has no row or the row
     * does not carry the field.
     */
    public function translationValue(string $field, string $locale): ?string
    {
        return $this->translation($locale)?->contentFor($field);
    }

    /**
     * What a reader of one locale should see. The base column holds the language
     * the record was written in, so a reader of that language gets it straight
     * away; a reader of another language gets their own translation, then the
     * configured fallback, then the base column. No accessor shadows a column:
     * $model->title is still the column, and this method is how a translation is
     * asked for.
     */
    public function translated(string $field, ?string $locale = null): mixed
    {
        $locale ??= app()->getLocale();

        if ($locale !== (string) config('app.locale')) {
            $value = $this->translationValue($field, $locale)
                ?? $this->translationValue($field, (string) config('app.fallback_locale'));

            if ($value !== null) {
                return $value;
            }
        }

        return $this->getAttribute($field);
    }

    /**
     * The fields the caller names, stored for one locale. Nothing is assumed
     * about their names, so a model translates whatever it carries.
     *
     * @param  array<string, string|null>  $fields
     */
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
