<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class TicketService
{
    /**
     * How many times a create is tried before the failure is reported.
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
     * @param  array<string, mixed>  $data
     */
    private function store(User $user, array $data): Ticket
    {
        return DB::transaction(function () use ($user, $data): Ticket {
            $number = (int) Ticket::query()->lockForUpdate()->max('number') + 1;

            return Ticket::create([
                'number' => $number,
                'title' => (string) $data['title'],
                'status' => (string) $data['status'],
                'priority' => (string) $data['priority'],
                'category_id' => $this->optionalId($data, 'category_id'),
                'assignee_id' => $this->assigneeId($user, $data),
                'due_date' => $data['due_date'] ?? null,
                'created_by' => $user->id,
            ]);
        }, self::ATTEMPTS);
    }

    /**
     * A lost race on the number meets the unique index and comes back as a
     * duplicate key, which DB::transaction does not retry on its own: it retries
     * a deadlock and a lock wait only. 23000 is that duplicate key.
     */
    private function lostTheRace(QueryException $exception): bool
    {
        $state = (string) ($exception->errorInfo[0] ?? $exception->getCode());

        return $state === '23000';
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
