<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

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
