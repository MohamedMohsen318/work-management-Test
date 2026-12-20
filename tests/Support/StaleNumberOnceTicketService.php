<?php

namespace Tests\Support;

use App\Services\TicketService;

class StaleNumberOnceTicketService extends TicketService
{
    public int $attempts = 0;

    protected function nextNumber(): int
    {
        $this->attempts++;

        if ($this->attempts === 1) {
            return 2;
        }

        return parent::nextNumber();
    }
}
