<?php

namespace App\Models\Traits;

use App\Enums\TicketStatus;
use App\Support\TicketTransitions;

trait HasActivityLabelsTrait
{
    /**
     * The old value as a reader of the app sees it: a status is shown by its Arabic
     * label, and anything else is shown as it was stored.
     */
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
            self::EVENT_CREATED => 'أُنشئت التذكرة',
            default => TicketTransitions::labels()[$this->event] ?? $this->event,
        };
    }
}
