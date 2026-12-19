<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Ticket;
use App\Models\TicketCounter;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class TicketService
{
    /**
     * How many times a create is tried before the failure is raised.
     */
    private const ATTEMPTS = 3;

    public function __construct(private readonly ActivityRecorder $activities = new ActivityRecorder)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Ticket
    {
        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                return $this->store($user, $data);
            } catch (QueryException $exception) {
                if ($attempt >= self::ATTEMPTS || ! $this->lostTheRace($exception)) {
                    throw $exception;
                }
            }
        }
    }

    /**
     * One transaction per attempt, so a failed attempt leaves nothing behind and
     * the next one reads the number again.
     *
     * @param  array<string, mixed>  $data
     */
    private function store(User $user, array $data): Ticket
    {
        return DB::transaction(function () use ($user, $data): Ticket {
            $ticket = Ticket::create([
                'number' => $this->nextNumber(),
                'title' => (string) $data['title'],
                'description' => $this->optionalString($data, 'description'),
                'status' => (string) $data['status'],
                'priority' => (string) $data['priority'],
                'category_id' => $this->optionalId($data, 'category_id'),
                'assignee_id' => $this->assigneeId($user, $data),
                'due_date' => $data['due_date'] ?? null,
                'created_by' => $user->id,
            ]);

            $this->storeTranslations($ticket, $data);

            $this->activities->record($ticket, Activity::EVENT_CREATED, $user);

            return $ticket;
        });
    }

    /**
     * The English fields of the form, written only when the user filled one. A
     * ticket with no translation keeps the column as its only wording.
     *
     * @param  array<string, mixed>  $data
     */
    private function storeTranslations(Ticket $ticket, array $data): void
    {
        $fields = [
            'title' => $this->optionalString($data, 'title_en'),
            'description' => $this->optionalString($data, 'description_en'),
        ];

        if (array_filter($fields, fn (?string $value): bool => $value !== null) === []) {
            return;
        }

        $ticket->setTranslation('en', $fields);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function optionalString(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * The number this create takes. It is read from the counter row and the row is
     * held until the transaction ends, so two creates take turns instead of reading
     * the same value. The number comes from the counter, not from the highest row
     * in the tickets table, so a deleted ticket does not give its number back.
     */
    protected function nextNumber(): int
    {
        $counter = TicketCounter::query()->orderBy('id')->lockForUpdate()->first();

        if ($counter === null) {
            TicketCounter::syncWithTickets();

            $counter = TicketCounter::query()->orderBy('id')->lockForUpdate()->firstOrFail();
        }

        $number = (int) $counter->next_number;

        $counter->update(['next_number' => $number + 1]);

        return $number;
    }

    /**
     * A lost race arrives as a deadlock or a lock wait timeout when two creates want
     * the counter row, and as a duplicate on the number if a number ever comes from
     * somewhere other than the counter. Nothing else is tried again: a foreign key
     * or any other integrity error is a real failure and is raised.
     */
    private function lostTheRace(QueryException $exception): bool
    {
        $code = $exception->errorInfo[1] ?? null;
        $message = $exception->getMessage();

        if ($code === 1062) {
            // MySQL names the index tickets_number_unique, older builds name the
            // column instead.
            return str_contains($message, 'tickets_number_unique') || str_contains($message, "key 'number'");
        }

        if (in_array($code, [1213, 1205], true)) {
            return true;
        }

        return str_contains($message, 'UNIQUE constraint failed: tickets.number')
            || str_contains($message, 'database is locked');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assigneeId(User $user, array $data): ?int
    {
        if (! $user->canAssignTickets()) {
            return $user->id;
        }

        return $this->optionalId($data, 'assignee_id');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function optionalId(array $data, string $key): ?int
    {
        $value = $data[$key] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }
}
