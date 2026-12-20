<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskStatusRequest;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;

class TicketTaskController extends Controller
{
    public function store(StoreTaskRequest $request, Ticket $ticket, TaskService $service): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $service->create($ticket, $user, $request->validated());

        return redirect()
            ->route('tickets.show', ['ticket' => $ticket, 'tab' => 'tasks'])
            ->with('status', __('tickets.flash.task_added'));
    }

    public function update(UpdateTaskStatusRequest $request, Ticket $ticket, Task $task, TaskService $service): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $to = TaskStatus::from((string) $request->validated('status'));

        $service->move($task, $to);

        return redirect()
            ->route('tickets.show', ['ticket' => $ticket, 'tab' => 'tasks'])
            ->with('status', __('tickets.flash.task_status', ['status' => $to->label()]));
    }
}
