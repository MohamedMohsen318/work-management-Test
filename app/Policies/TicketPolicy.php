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

    public function comment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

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

    public function uploadAttachment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    public function deleteAttachment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    public function downloadAttachment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }
}
