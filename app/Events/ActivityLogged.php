<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Spatie\Activitylog\Models\Activity;

class ActivityLogged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Activity $activity) {}

    public function broadcastOn(): array
    {
        return [new Channel('activities')];
    }

    public function broadcastAs(): string
    {
        return 'activity.logged';
    }

    public function broadcastWith(): array
    {
        return [
            'id'          => $this->activity->id,
            'event'       => $this->activity->event,
            'log_name'    => $this->activity->log_name,
            'description' => $this->activity->description,
            'subject_id'  => $this->activity->subject_id,
            'properties'  => $this->activity->properties->toArray(),
            'created_at'  => $this->activity->created_at->toISOString(),
        ];
    }
}
