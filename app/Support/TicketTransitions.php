<?php

namespace App\Support;

use App\Enums\TicketStatus;

class TicketTransitions
{
    /**
     * The moves the workflow allows, keyed by the status the ticket leaves and the
     * status it enters. A move outside this table is refused.
     *
     * @return array<string, string> the target status => the name of the move
     */
    public static function from(TicketStatus $status): array
    {
        return match ($status) {
            TicketStatus::Open => [
                TicketStatus::InProgress->value => 'start',
                TicketStatus::Closed->value => 'close',
            ],
            TicketStatus::InProgress => [
                TicketStatus::Resolved->value => 'resolve',
                TicketStatus::Open->value => 'return_to_open',
                TicketStatus::Closed->value => 'close',
            ],
            TicketStatus::Resolved => [
                TicketStatus::InProgress->value => 'reject',
                TicketStatus::Closed->value => 'close',
            ],
            TicketStatus::Closed => [
                TicketStatus::Open->value => 'reopen',
            ],
        };
    }

    /**
     * The name of the move that takes a ticket from one status to another, or null
     * when the workflow has no such move.
     */
    public static function move(TicketStatus $from, TicketStatus $to): ?string
    {
        return self::from($from)[$to->value] ?? null;
    }

    /**
     * A close and a reopen change what the team has decided, so both carry a reason.
     */
    public static function requiresReason(string $move): bool
    {
        return in_array($move, ['close', 'reopen'], true);
    }

    /**
     * The statuses a new ticket may start in, with their labels. The rest come only
     * from a move, so a ticket cannot be born closed with no reason in the log.
     *
     * @return array<string, string>
     */
    public static function creatable(): array
    {
        $labels = TicketStatus::labels();

        return array_intersect_key($labels, array_flip([
            TicketStatus::Open->value,
            TicketStatus::InProgress->value,
        ]));
    }

    /**
     * @return array<string, string>
     */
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
