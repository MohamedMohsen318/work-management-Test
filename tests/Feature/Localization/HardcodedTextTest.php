<?php

namespace Tests\Feature\Localization;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class HardcodedTextTest extends TestCase
{
    public function test_no_view_carries_a_hardcoded_arabic_string(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            $this->assertDoesNotMatchRegularExpression(
                '/[\x{0600}-\x{06FF}]/u',
                $file->getContents(),
                $file->getRelativePathname().' carries Arabic outside the language files',
            );
        }
    }
}
