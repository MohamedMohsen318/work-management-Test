<?php

namespace App\Models\Traits;

use App\Models\Ticket;

trait AdvancesTicketNumbersTrait
{
    public static function advancePast(int $number): void
    {
        static::query()
            ->where('next_number', '<=', $number)
            ->update(['next_number' => $number + 1]);
    }

    public static function syncWithTickets(): void
    {
        $next = max(1, ((int) Ticket::query()->max('number')) + 1);

        $counter = static::query()->orderBy('id')->first();

        if ($counter === null) {
            static::create(['next_number' => $next]);

            return;
        }

        if ((int) $counter->next_number < $next) {
            $counter->update(['next_number' => $next]);
        }
    }
}
