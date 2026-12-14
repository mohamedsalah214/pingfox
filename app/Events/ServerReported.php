<?php

namespace App\Events;

use App\Models\Server;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class ServerReported implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public readonly Server $server) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('pingfox');
    }

    public function broadcastAs(): string
    {
        return 'server.reported';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->server->id,
            'status' => $this->server->status->value,
            'cpu' => $this->server->cpu_percent,
            'ram' => $this->server->ram_percent,
        ];
    }
}
