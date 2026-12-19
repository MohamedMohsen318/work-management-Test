<?php

namespace App\Models\Traits;

use App\Models\Role;

trait HasTicketPermissionsTrait
{
    /**
     * Who may see every ticket, not only the ones assigned to them.
     */
    public function canSeeAllTickets(): bool
    {
        return $this->hasAnyRole([Role::ADMIN, Role::PROJECT_MANAGER]);
    }

    /**
     * Who may choose the assignee of a ticket.
     */
    public function canAssignTickets(): bool
    {
        return $this->hasAnyRole([Role::ADMIN, Role::PROJECT_MANAGER]);
    }

    /**
     * Who may narrow the ticket list by assignee.
     */
    public function canFilterByAssignee(): bool
    {
        return $this->hasAnyRole([Role::ADMIN, Role::PROJECT_MANAGER]);
    }

    /**
     * Who may use the ticket side at all. An account with none of the three
     * roles is not a member of the team, so no ticket reaches it, not even one
     * that names it as the assignee.
     */
    public function mayUseTickets(): bool
    {
        return $this->hasAnyRole([Role::ADMIN, Role::PROJECT_MANAGER, Role::MEMBER]);
    }
}
