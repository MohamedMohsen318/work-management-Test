<?php

namespace Tests\Support;

use App\Services\TicketService;

/**
 * Reads the number once before another create commits its own, which is what a
 * race on an empty table looks like: the first insert meets the unique index and
 * the retry reads the number again.
 */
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
