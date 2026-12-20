<?php

namespace Tests\Unit;

use App\Support\Locales;
use Tests\TestCase;

class TranslationFilesTest extends TestCase
{
    public function test_every_english_file_has_a_file_in_every_supported_locale(): void
    {
        $english = glob(lang_path('en/*.php')) ?: [];

        $this->assertNotEmpty($english);

        foreach (Locales::SUPPORTED as $locale) {
            foreach ($english as $file) {
                $path = lang_path($locale.'/'.basename($file));

                $this->assertFileExists($path);
            }
        }
    }

    public function test_the_files_of_every_locale_hold_the_same_keys(): void
    {
        foreach (glob(lang_path('en/*.php')) ?: [] as $file) {
            $name = basename($file);

            $english = $this->keys(require $file);

            foreach (Locales::SUPPORTED as $locale) {
                $translated = $this->keys(require lang_path($locale.'/'.$name));

                $this->assertSame($english, $translated, $name.' in '.$locale);
            }
        }
    }

    public function test_the_arabic_ticket_count_reads_naturally(): void
    {
        app()->setLocale('ar');

        $this->assertSame('لا تذاكر', trans_choice('tickets.index.count', 0));
        $this->assertSame('تذكرة واحدة', trans_choice('tickets.index.count', 1));
        $this->assertSame('تذكرتان', trans_choice('tickets.index.count', 2));
        $this->assertSame('3 تذاكر', trans_choice('tickets.index.count', 3));
        $this->assertSame('11 تذكرة', trans_choice('tickets.index.count', 11));

        app()->setLocale('en');

        $this->assertSame('One ticket', trans_choice('tickets.index.count', 1));
        $this->assertSame('4 tickets', trans_choice('tickets.index.count', 4));
    }

    private function keys(array $lines, string $prefix = ''): array
    {
        $keys = [];

        foreach ($lines as $key => $value) {
            if (is_array($value)) {
                $keys = array_merge($keys, $this->keys($value, $prefix.$key.'.'));

                continue;
            }

            $keys[] = $prefix.$key;
        }

        sort($keys);

        return $keys;
    }
}
