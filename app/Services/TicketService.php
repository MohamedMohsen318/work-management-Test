<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TicketService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Ticket
    {
        return DB::transaction(function () use ($user, $data): Ticket {
            $number = (int) Ticket::query()->lockForUpdate()->max('number') + 1;

            return Ticket::create([
                'number' => $number,
                'title' => (string) $data['title'],
                'status' => (string) $data['status'],
                'priority' => (string) $data['priority'],
                'assignee_id' => $this->assigneeId($user, $data),
                'due_date' => $data['due_date'] ?? null,
                'created_by' => $user->id,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assigneeId(User $user, array $data): ?int
    {
        if (! $user->canSeeAllTickets()) {
            return $user->id;
        }

        $assignee = $data['assignee_id'] ?? null;

        return is_numeric($assignee) ? (int) $assignee : null;
    }
}
