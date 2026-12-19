<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketTransitions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TicketStatusService
{
    public function __construct(private readonly ActivityRecorder $activities = new ActivityRecorder) {}

    /**
     * The move runs in one transaction that holds the ticket row, so the status it
     * reads is the status it writes from. A page that went stale is refused instead
     * of being applied to a state the user never saw.
     */
    public function move(User $user, Ticket $ticket, TicketStatus $to, TicketStatus $expected, ?string $reason): Ticket
    {
        return DB::transaction(function () use ($user, $ticket, $to, $expected, $reason): Ticket {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->getKey());

            if ($locked->status !== $expected->value) {
                throw ValidationException::withMessages([
                    'status' => 'تغيّرت حالة التذكرة من شخص آخر. أعد تحميل الصفحة ثم حاول مرة أخرى.',
                ]);
            }

            $from = TicketStatus::tryFrom((string) $locked->status);
            $move = $from instanceof TicketStatus ? TicketTransitions::move($from, $to) : null;

            if (! $from instanceof TicketStatus || $move === null) {
                throw ValidationException::withMessages([
                    'status' => 'لا يمكن نقل التذكرة من حالتها الحالية إلى هذه الحالة.',
                ]);
            }

            if (TicketTransitions::requiresReason($move) && $reason === null) {
                throw ValidationException::withMessages([
                    'reason' => 'السبب مطلوب لهذا التغيير.',
                ]);
            }

            $locked->update(['status' => $to->value]);

            $this->activities->record($locked, $move, $user, $from->value, $to->value, $reason);

            return $locked;
        });
    }
}
