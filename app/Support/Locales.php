<?php

namespace App\Support;

class Locales
{
    public const SUPPORTED = ['ar', 'en'];

    public const RIGHT_TO_LEFT = ['ar'];

    public static function direction(string $locale): string
    {
        return in_array($locale, self::RIGHT_TO_LEFT, true) ? 'rtl' : 'ltr';
    }
}
