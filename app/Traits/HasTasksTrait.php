<?php

namespace App\Traits;

use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait HasTasksTrait
{
    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function taskProgress(): array
    {
        $counted = 0;
        $done = 0;

        foreach ($this->tasks as $task) {
            if ($task->status === TaskStatus::Draft->value) {
                continue;
            }

            $counted++;

            if ($task->status === TaskStatus::Completed->value) {
                $done++;
            }
        }

        return [
            'done' => $done,
            'total' => $counted,
            'percent' => $counted === 0 ? 0 : (int) round($done / $counted * 100),
        ];
    }
}
