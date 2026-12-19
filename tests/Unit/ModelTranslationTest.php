<?php

namespace Tests\Unit;

use App\Models\ModelTranslation;
use Tests\TestCase;

class ModelTranslationTest extends TestCase
{
    public function test_the_owner_columns_are_not_fillable(): void
    {
        $this->assertSame(['locale', 'content'], (new ModelTranslation)->getFillable());
    }

    public function test_the_content_is_cast_to_an_array(): void
    {
        $translation = new ModelTranslation([
            'locale' => 'en',
            'content' => ['title' => 'The invoice is not saved'],
        ]);

        $this->assertSame(['title' => 'The invoice is not saved'], $translation->content);
        $this->assertSame('The invoice is not saved', $translation->contentFor('title'));
        $this->assertNull($translation->contentFor('description'));
    }
}
