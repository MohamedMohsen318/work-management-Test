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
            'title.required' => 'عنوان المهمة مطلوب.',
            'title.max' => 'عنوان المهمة أطول من 255 حرف.',
            'status.required' => 'حالة المهمة مطلوبة.',
            'status.in' => 'حالة المهمة غير معروفة.',
            'assignee_id.integer' => 'المسؤول المختار غير صحيح.',
            'assignee_id.assignable_user' => 'المسؤول المختار غير موجود.',
            'assignee_id.prohibited' => 'لا يمكنك تعيين مسؤول لهذه المهمة.',
            'due_date.date' => 'تاريخ استحقاق المهمة غير صحيح.',
        ];
    }
}
