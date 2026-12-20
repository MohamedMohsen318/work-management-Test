<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use App\Models\User;
use App\Rules\AssignableUser;
use App\Support\TicketTransitions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->user();

        $mayChooseAssignee = $user instanceof User && $user->canAssignTickets();

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'description_en' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'string', Rule::in(array_keys(TicketTransitions::creatable()))],
            'priority' => ['required', 'string', Rule::in(array_keys(TicketPriority::labels()))],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'assignee_id' => $mayChooseAssignee
                ? ['bail', 'nullable', 'integer', new AssignableUser]
                : ['prohibited'],
            'due_date' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => __('tickets.validation.title_required'),
            'title.max' => __('tickets.validation.title_max'),
            'description.max' => __('tickets.validation.description_max'),
            'title_en.max' => __('tickets.validation.title_en_max'),
            'description_en.max' => __('tickets.validation.description_en_max'),
            'status.required' => __('tickets.validation.status_required'),
            'status.in' => __('tickets.validation.status_in'),
            'priority.required' => __('tickets.validation.priority_required'),
            'priority.in' => __('tickets.validation.priority_in'),
            'category_id.integer' => __('tickets.validation.category_integer'),
            'category_id.exists' => __('tickets.validation.category_exists'),
            'assignee_id.integer' => __('tickets.validation.assignee_integer'),
            'assignee_id.assignable_user' => __('tickets.validation.assignee_missing'),
            'assignee_id.prohibited' => __('tickets.validation.assignee_prohibited'),
            'due_date.date' => __('tickets.validation.due_date'),
        ];
    }
}
