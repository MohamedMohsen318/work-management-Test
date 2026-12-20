<?php

namespace App\Http\Requests;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketTransitions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateTicketStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ticket = $this->route('ticket');
        $user = $this->user();

        if (! $ticket instanceof Ticket || ! $user instanceof User) {
            return false;
        }

        abort_unless(Gate::allows('view', $ticket), 404);

        $move = $this->move();

        if ($move === null) {
            return true;
        }

        abort_unless(Gate::allows('updateStatus', [$ticket, $move]), 403);

        return true;
    }

    private function move(): ?string
    {
        return TicketTransitions::move(
            (string) $this->input('expected_status'),
            (string) $this->input('status'),
        );
    }

    public function rules(): array
    {
        $move = $this->move();

        $reasonRequired = $move !== null && TicketTransitions::requiresReason($move);

        return [
            'status' => ['required', 'string', Rule::in(TicketStatus::values())],
            'expected_status' => ['required', 'string', Rule::in(TicketStatus::values())],
            'reason' => $reasonRequired
                ? ['required', 'string', 'min:10', 'max:500']
                : ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'الحالة الجديدة مطلوبة.',
            'status.in' => 'الحالة الجديدة غير معروفة.',
            'expected_status.required' => 'أعد تحميل الصفحة ثم حاول مرة أخرى.',
            'expected_status.in' => 'أعد تحميل الصفحة ثم حاول مرة أخرى.',
            'reason.required' => 'السبب مطلوب لهذا التغيير.',
            'reason.min' => 'السبب أقصر من 10 أحرف.',
            'reason.max' => 'السبب أطول من 500 حرف.',
        ];
    }
}
