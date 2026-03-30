<?php

namespace App\Observers;

use App\Events\ActivityLogged;
use Spatie\Activitylog\Models\Activity;

class ActivityObserver
{
    /**
     * Broadcast a WebSocket event whenever a new activity log entry is created.
     * Only broadcasts for the 'employee' log so other log names are ignored.
     */
    public function created(Activity $activity): void
    {
        if ($activity->log_name === 'employee') {
            ActivityLogged::dispatch($activity);
        }
    }
}
