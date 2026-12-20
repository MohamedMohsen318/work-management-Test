<?php

namespace App\Traits;

use App\Enums\TicketStatus;
use App\Support\TicketTransitions;

trait HasActivityLabelsTrait
{
    public function oldValueLabel(): ?string
    {
        return $this->valueLabel($this->old_value);
    }

    public function newValueLabel(): ?string
    {
        return $this->valueLabel($this->new_value);
    }

    private function valueLabel(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return TicketStatus::tryFrom($value)?->label() ?? $value;
    }

    public function eventLabel(): string
    {
        return match ($this->event) {
            self::EVENT_CREATED => __('tickets.activity.created'),
            default => TicketTransitions::labels()[$this->event] ?? $this->event,
        };
    }
}
