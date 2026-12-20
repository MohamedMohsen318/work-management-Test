<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Http\Requests\UpdateTicketStatusRequest;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketStatusService;
use Illuminate\Http\RedirectResponse;

class TicketStatusController extends Controller
{
    public function update(UpdateTicketStatusRequest $request, Ticket $ticket, TicketStatusService $service): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $reason = $request->validated('reason');

        $moved = $service->move(
            $user,
            $ticket,
            TicketStatus::from((string) $request->validated('status')),
            TicketStatus::from((string) $request->validated('expected_status')),
            is_string($reason) ? $reason : null,
        );

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', __('tickets.flash.status', ['status' => TicketStatus::labelFor((string) $moved->status)]));
    }
}
