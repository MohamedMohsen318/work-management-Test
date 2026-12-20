<?php

namespace App\Enums;

use App\Traits\HasLabelsTrait;

enum TaskStatus: string
{
    use HasLabelsTrait;

    case Draft = 'draft';

    case Open = 'open';

    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('enums.task_status.draft'),
            self::Open => __('enums.task_status.open'),
            self::Completed => __('enums.task_status.completed'),
        };
    }
}
