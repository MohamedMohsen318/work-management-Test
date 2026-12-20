<?php

namespace App\Http\Requests;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateTaskStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ticket = $this->route('ticket');
        $task = $this->route('task');

        if (! $ticket instanceof Ticket || ! $task instanceof Task) {
            return false;
        }

        abort_unless((int) $task->ticket_id === $ticket->id, 404);
        abort_unless(Gate::allows('view', $ticket), 404);

        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(TaskStatus::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => __('tickets.validation.task_move_status_required'),
            'status.in' => __('tickets.validation.task_move_status_in'),
        ];
    }
}
