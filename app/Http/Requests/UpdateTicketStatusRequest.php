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
    /**
     * The policy runs before the rules do, so a ticket the user may not see answers
     * 404 and a move the user may not make answers 403, whatever the body says. The
     * move is read from the status the user saw, not the one the ticket has now: a
     * page that went stale is refused by the service, and reading the status here
     * would let a stale form skip the question of who may make the move.
     */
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

    /**
     * The move the form asked for, read from the status the user saw. Null when
     * either status is unknown or the workflow has no such move.
     */
    private function move(): ?string
    {
        $from = TicketStatus::tryFrom((string) $this->input('expected_status'));
        $to = TicketStatus::tryFrom((string) $this->input('status'));

        if (! $from instanceof TicketStatus || ! $to instanceof TicketStatus) {
            return null;
        }

        return TicketTransitions::move($from, $to);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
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

    /**
     * @return array<string, string>
     */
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
