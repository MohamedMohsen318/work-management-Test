<?php

namespace App\Enums;

use App\Traits\HasLabelsTrait;

enum TicketStatus: string
{
    use HasLabelsTrait;

    case Open = 'open';

    case InProgress = 'in_progress';

    case Resolved = 'resolved';

    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => __('enums.ticket_status.open'),
            self::InProgress => __('enums.ticket_status.in_progress'),
            self::Resolved => __('enums.ticket_status.resolved'),
            self::Closed => __('enums.ticket_status.closed'),
        };
    }
}
