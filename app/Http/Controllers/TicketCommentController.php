<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Ticket;
use App\Models\User;
use App\Services\CommentService;
use Illuminate\Http\RedirectResponse;

class TicketCommentController extends Controller
{
    public function store(StoreCommentRequest $request, Ticket $ticket, CommentService $service): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $service->write($ticket, $user, (string) $request->validated('body'));

        return redirect()
            ->route('tickets.show', ['ticket' => $ticket, 'tab' => 'comments', 'comments_page' => $ticket->commentPages()])
            ->with('status', __('tickets.flash.comment_added'));
    }
}
