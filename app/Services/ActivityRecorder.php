<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityRecorder
{
    public function record(
        Model $subject,
        string $event,
        User $actor,
        ?string $oldValue = null,
        ?string $newValue = null,
        ?string $note = null,
    ): Activity {
        $activity = new Activity([
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'event' => $event,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'note' => $note,
        ]);

        $activity->subject()->associate($subject);
        $activity->save();

        return $activity;
    }
}
