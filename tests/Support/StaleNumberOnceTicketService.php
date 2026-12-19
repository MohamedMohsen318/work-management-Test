<?php

namespace Tests\Support;

use App\Services\TicketService;

/**
 * Answers with a number that a row already took, the way a number written outside
 * the counter does: the first insert meets the unique index and the retry reads
 * the counter again.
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
