<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';

    case InProgress = 'in_progress';

    case Resolved = 'resolved';

    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'مفتوحة',
            self::InProgress => 'قيد التنفيذ',
            self::Resolved => 'تم الحل',
            self::Closed => 'مغلقة',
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
        return array_map(fn (self $status): string => $status->value, self::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        $labels = [];

        foreach (self::cases() as $status) {
            $labels[$status->value] = $status->label();
        }

        return $labels;
    }
}
