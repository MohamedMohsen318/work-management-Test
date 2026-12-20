<?php

namespace App\Enums;

trait HasLabelsTrait
{
    public static function labelFor(string $value): string
    {
        return self::tryFrom($value)?->label() ?? $value;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return array_combine(
            self::values(),
            array_map(static fn (self $case): string => $case->label(), self::cases()),
        );
    }
}
