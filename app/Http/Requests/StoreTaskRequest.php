<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use App\Models\User;
use App\Rules\AssignableUser;
use App\Support\TaskStates;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ticket = $this->route('ticket');

        if (! $ticket instanceof Ticket) {
            return false;
        }

        abort_unless(Gate::allows('view', $ticket), 404);

        return true;
    }

    public function rules(): array
    {
        $user = $this->user();

        $mayChooseAssignee = $user instanceof User && $user->canAssignTickets();

        return [
            'title' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', Rule::in(array_keys(TaskStates::creatable()))],
            'assignee_id' => $mayChooseAssignee
                ? ['bail', 'nullable', 'integer', new AssignableUser]
                : ['prohibited'],
            'due_date' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => __('tickets.validation.task_title_required'),
            'title.max' => __('tickets.validation.task_title_max'),
            'status.required' => __('tickets.validation.task_status_required'),
            'status.in' => __('tickets.validation.task_status_in'),
            'assignee_id.integer' => __('tickets.validation.assignee_integer'),
            'assignee_id.assignable_user' => __('tickets.validation.assignee_missing'),
            'assignee_id.prohibited' => __('tickets.validation.task_assignee_prohibited'),
            'due_date.date' => __('tickets.validation.task_due_date'),
        ];
    }
}
