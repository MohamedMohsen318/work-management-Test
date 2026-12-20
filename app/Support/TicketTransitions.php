<?php

namespace App\Support;

use App\Enums\TicketStatus;

class TicketTransitions
{
    public const MEMBER_MOVES = ['start', 'resolve'];

    public static function from(string $status): array
    {
        return match ($status) {
            TicketStatus::Open->value => [
                TicketStatus::InProgress->value => 'start',
                TicketStatus::Closed->value => 'close',
            ],
            TicketStatus::InProgress->value => [
                TicketStatus::Resolved->value => 'resolve',
                TicketStatus::Open->value => 'return_to_open',
                TicketStatus::Closed->value => 'close',
            ],
            TicketStatus::Resolved->value => [
                TicketStatus::InProgress->value => 'reject',
                TicketStatus::Closed->value => 'close',
            ],
            TicketStatus::Closed->value => [
                TicketStatus::Open->value => 'reopen',
            ],
            default => [],
        };
    }

    public static function move(string $from, string $to): ?string
    {
        return self::from($from)[$to] ?? null;
    }

    public static function requiresReason(string $move): bool
    {
        return in_array($move, ['close', 'reopen'], true);
    }

    public static function creatable(): array
    {
        $labels = TicketStatus::labels();

        return array_intersect_key($labels, array_flip([
            TicketStatus::Open->value,
            TicketStatus::InProgress->value,
        ]));
    }

    public static function labels(): array
    {
        return [
            'start' => 'بدء العمل',
            'resolve' => 'تم الحل',
            'return_to_open' => 'إعادة إلى مفتوحة',
            'reject' => 'رفض الحل',
            'close' => 'إغلاق',
            'reopen' => 'إعادة الفتح',
        ];
    }
}
