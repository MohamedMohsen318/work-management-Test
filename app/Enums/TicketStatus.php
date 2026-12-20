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

    public static function labelFor(string $value): string
    {
        return self::tryFrom($value)?->label() ?? $value;
    }

    public static function values(): array
    {
        return array_map(fn (self $status): string => $status->value, self::cases());
    }

    public static function labels(): array
    {
        $labels = [];

        foreach (self::cases() as $status) {
            $labels[$status->value] = $status->label();
        }

        return $labels;
    }
}
