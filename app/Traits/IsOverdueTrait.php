<?php

namespace App\Traits;

use App\Enums\TaskStatus;

trait IsOverdueTrait
{
    public function isOverdue(): bool
    {
        return $this->status === TaskStatus::Open->value
            && $this->due_date !== null
            && now()->startOfDay()->gt($this->due_date);
    }
}
