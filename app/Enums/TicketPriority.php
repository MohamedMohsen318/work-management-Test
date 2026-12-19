<?php

namespace App\Enums;

enum TicketPriority: string
{
    case Low = 'low';

    case Medium = 'medium';

    case High = 'high';

    case Urgent = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'منخفضة',
            self::Medium => 'متوسطة',
            self::High => 'عالية',
            self::Urgent => 'عاجلة',
        };
    }

    /**
     * The label for a stored value, or the value itself when it is one this enum
     * does not know, so a row written outside the application still reads as
     * something rather than as a blank.
     */
    public static function labelFor(string $value): string
    {
        return self::tryFrom($value)?->label() ?? $value;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $priority): string => $priority->value, self::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        $labels = [];

        foreach (self::cases() as $priority) {
            $labels[$priority->value] = $priority->label();
        }

        return $labels;
    }
}
