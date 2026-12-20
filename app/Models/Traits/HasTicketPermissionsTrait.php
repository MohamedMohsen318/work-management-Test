<?php

namespace App\Models\Traits;

use App\Models\Role;

trait HasTicketPermissionsTrait
{
    public function canSeeAllTickets(): bool
    {
        return $this->hasAnyRole([Role::ADMIN, Role::PROJECT_MANAGER]);
    }

    public function canAssignTickets(): bool
    {
        return $this->hasAnyRole([Role::ADMIN, Role::PROJECT_MANAGER]);
    }

    public function canFilterByAssignee(): bool
    {
        return $this->hasAnyRole([Role::ADMIN, Role::PROJECT_MANAGER]);
    }

    public function mayUseTickets(): bool
    {
        return $this->hasAnyRole([Role::ADMIN, Role::PROJECT_MANAGER, Role::MEMBER]);
    }
}
