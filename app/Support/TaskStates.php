<?php

namespace App\Support;

use App\Enums\TaskStatus;

class TaskStates
{
    public static function from(string $status): array
    {
        return match ($status) {
            TaskStatus::Draft->value => [TaskStatus::Open->value => __('enums.task_move.start')],
            TaskStatus::Open->value => [TaskStatus::Completed->value => __('enums.task_move.complete')],
            TaskStatus::Completed->value => [TaskStatus::Open->value => __('enums.task_move.reopen')],
            default => [],
        };
    }

    public static function creatable(): array
    {
        $labels = TaskStatus::labels();

        return array_intersect_key($labels, array_flip([
            TaskStatus::Draft->value,
            TaskStatus::Open->value,
        ]));
    }
}
