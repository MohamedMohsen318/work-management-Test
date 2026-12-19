<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketCounter extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'next_number',
    ];

    /**
     * The counter never goes backwards, so a number that was handed out is not
     * handed out again after the ticket that carried it is deleted.
     */
    public static function advancePast(int $number): void
    {
        static::query()
            ->where('next_number', '<=', $number)
            ->update(['next_number' => $number + 1]);
    }

    /**
     * A seeder or a person can write a number the counter has not reached yet,
     * so the counter is put back in step with the rows that exist.
     */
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
