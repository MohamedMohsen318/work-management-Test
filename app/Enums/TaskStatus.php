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
            self::Draft => 'مسودة',
            self::Open => 'مفتوحة',
            self::Completed => 'مكتملة',
        };
    }
}
