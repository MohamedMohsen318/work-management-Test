<?php

namespace App\Traits;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasActivitiesTrait
{
    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject');
    }
}
