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

    public static function labelFor(string $value): string
    {
        return self::tryFrom($value)?->label() ?? $value;
    }

    public static function values(): array
    {
        return array_map(fn (self $priority): string => $priority->value, self::cases());
    }

    public static function labels(): array
    {
        $labels = [];

        foreach (self::cases() as $priority) {
            $labels[$priority->value] = $priority->label();
        }

        return $labels;
    }
}
