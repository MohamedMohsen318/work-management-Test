<?php

namespace App\Enums;

use App\Traits\HasLabelsTrait;

enum TicketPriority: string
{
    use HasLabelsTrait;

    case Low = 'low';

    case Medium = 'medium';

    case High = 'high';

    case Urgent = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::Low => __('enums.ticket_priority.low'),
            self::Medium => __('enums.ticket_priority.medium'),
            self::High => __('enums.ticket_priority.high'),
            self::Urgent => __('enums.ticket_priority.urgent'),
        };
    }
}
