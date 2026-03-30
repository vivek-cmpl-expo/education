<?php

namespace App\Events;

use App\Models\Employee;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EmployeeUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $action,        // created | updated | deleted
        public ?Employee $employee
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel('employees')];
    }

    public function broadcastAs(): string
    {
        return 'employee.' . $this->action;
    }

    public function broadcastWith(): array
    {
        return [
            'action'   => $this->action,
            'employee' => $this->employee,
        ];
    }
}
