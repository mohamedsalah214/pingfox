<?php

namespace App\Events;

use App\Models\Monitor;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Pushed to open dashboards over Reverb after every check, so they re-render
 * right away. Sent "now" because it is already raised inside a queued job.
 */
class MonitorChecked implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public readonly Monitor $monitor) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('pingfox');
    }

    public function broadcastAs(): string
    {
        return 'monitor.checked';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->monitor->id,
            'status' => $this->monitor->status->value,
            'response_time_ms' => $this->monitor->last_response_time_ms,
        ];
    }
}
