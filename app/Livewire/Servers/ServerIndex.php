<?php

namespace App\Livewire\Servers;

use App\Livewire\Concerns\LiveUpdates;
use App\Models\Server;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ServerIndex extends Component
{
    use LiveUpdates;

    protected function liveEvents(): array
    {
        return ['.server.reported'];
    }

    public function render()
    {
        $servers = Server::query()
            ->orderByRaw("CASE status WHEN 'down' THEN 0 WHEN 'pending' THEN 1 WHEN 'up' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get();

        return view('livewire.servers.index', [
            'servers' => $servers,
            'down' => $servers->where('status.value', 'down')->count(),
        ])->title(__('Servers'));
    }
}
