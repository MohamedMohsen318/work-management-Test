<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class TicketService
{
    /**
     * How many times a create is tried before the failure is raised.
     */
    private const ATTEMPTS = 3;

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
            return Ticket::create([
                'number' => $this->nextNumber(),
                'title' => (string) $data['title'],
                'status' => (string) $data['status'],
                'priority' => (string) $data['priority'],
                'category_id' => $this->optionalId($data, 'category_id'),
                'assignee_id' => $this->assigneeId($user, $data),
                'due_date' => $data['due_date'] ?? null,
                'created_by' => $user->id,
            ]);
        });
    }

    /**
     * The number this create takes. The locking read holds the row it read, but on
     * an empty table there is no row to hold, so two creates can read the same
     * maximum; the unique index is what settles that.
     */
    protected function nextNumber(): int
    {
        return (int) Ticket::query()->lockForUpdate()->max('number') + 1;
    }

    /**
     * A lost race arrives as a duplicate on the number from the unique index, or as
     * a deadlock when two creates hold the read. Nothing else is tried again: a
     * foreign key or any other integrity error is a real failure and is raised.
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
