<?php

namespace App\Models\Traits;

trait HasTranslationContentTrait
{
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
