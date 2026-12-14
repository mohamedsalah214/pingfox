<?php

namespace App\Events;

use App\Models\Site;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class SiteReported implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public readonly Site $site) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('pingfox');
    }

    public function broadcastAs(): string
    {
        return 'site.reported';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->site->id,
            'status' => $this->site->status->value,
        ];
    }
}
