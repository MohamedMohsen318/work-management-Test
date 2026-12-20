<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TaskStates;
use Illuminate\Validation\ValidationException;

class TaskService
{
    public function create(Ticket $ticket, User $user, array $data): Task
    {
        return $ticket->tasks()->create([
            'title' => (string) $data['title'],
            'status' => (string) $data['status'],
            'assignee_id' => $user->canAssignTickets() ? $this->optionalId($data, 'assignee_id') : $user->id,
            'due_date' => $data['due_date'] ?? null,
        ]);
    }

    public function move(Task $task, TaskStatus $to): Task
    {
        if (! array_key_exists($to->value, TaskStates::from((string) $task->status))) {
            throw ValidationException::withMessages([
                'status' => 'لا يمكن نقل المهمة من حالتها الحالية إلى هذه الحالة.',
            ]);
        }

        $task->update(['status' => $to->value]);

        return $task;
    }

    private function optionalId(array $data, string $key): ?int
    {
        $value = $data[$key] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }
}
