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
            'status.required' => __('tickets.validation.move_status_required'),
            'status.in' => __('tickets.validation.move_status_in'),
            'expected_status.required' => __('tickets.validation.move_expected_required'),
            'expected_status.in' => __('tickets.validation.move_expected_required'),
            'reason.required' => __('tickets.validation.move_reason_required'),
            'reason.min' => __('tickets.validation.move_reason_min'),
            'reason.max' => __('tickets.validation.move_reason_max'),
        ];
    }
}
