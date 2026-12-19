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

    /**
     * @return array<string, array<int, mixed>>
     */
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

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'العنوان مطلوب.',
            'title.max' => 'العنوان أطول من 255 حرف.',
            'description.max' => 'الوصف أطول من 5000 حرف.',
            'title_en.max' => 'العنوان الإنجليزي أطول من 255 حرف.',
            'description_en.max' => 'الوصف الإنجليزي أطول من 5000 حرف.',
            'status.required' => 'الحالة مطلوبة.',
            'status.in' => 'الحالة غير معروفة.',
            'priority.required' => 'الأولوية مطلوبة.',
            'priority.in' => 'الأولوية غير معروفة.',
            'category_id.integer' => 'التصنيف المختار غير صحيح.',
            'category_id.exists' => 'التصنيف المختار غير موجود.',
            'assignee_id.integer' => 'المسؤول المختار غير صحيح.',
            'assignee_id.assignable_user' => 'المسؤول المختار غير موجود.',
            'assignee_id.prohibited' => 'لا يمكنك تعيين مسؤول لهذه التذكرة.',
            'due_date.date' => 'تاريخ الاستحقاق غير صحيح.',
        ];
    }
}
