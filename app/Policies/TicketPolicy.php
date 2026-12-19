<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketTransitions;

class TicketPolicy
{
    public function create(User $user): bool
    {
        return $user->mayUseTickets();
    }

    public function viewAny(User $user): bool
    {
        return $user->mayUseTickets();
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $user->mayUseTickets()
            && ($user->canSeeAllTickets() || $ticket->assignee_id === $user->id);
    }

    /**
     * Who may make a move. The transition table decides which moves exist and the
     * request names the one it asked for; this decides who may make it. A member is
     * held to starting and resolving a ticket that is theirs, and every move that
     * closes or reopens one is left to an admin or a project manager.
     */
    public function updateStatus(User $user, Ticket $ticket, string $move): bool
    {
        if (! $this->view($user, $ticket)) {
            return false;
        }

        if ($user->canSeeAllTickets()) {
            return true;
        }

        return in_array($move, TicketTransitions::MEMBER_MOVES, true);
    }

    /**
     * A file is part of the ticket, so whoever may see the ticket may add one.
     */
    public function uploadAttachment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    /**
     * The same rule for removing one: a file is part of the ticket.
     */
    public function deleteAttachment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    /**
     * And for opening one: a file is part of the ticket, so whoever may not see
     * the ticket may not read its files either.
     */
    public function downloadAttachment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }
}
