<?php

namespace App\Livewire\Servers;

use App\Livewire\Concerns\LiveUpdates;
use App\Livewire\Concerns\Toasts;
use App\Models\Server;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ShowServer extends Component
{
    use LiveUpdates, Toasts;

    public Server $server;

    public string $range = '1h';

    public const RANGES = [
        '1h' => ['label' => '1h', 'hours' => 1],
        '24h' => ['label' => '24h', 'hours' => 24],
        '7d' => ['label' => '7d', 'hours' => 168],
    ];

    protected function liveEvents(): array
    {
        return ['.server.reported'];
    }

    public function mount(Server $server): void
    {
        $this->server = $server;
    }

    public function setRange(string $range): void
    {
        if (array_key_exists($range, self::RANGES)) {
            $this->range = $range;
        }
    }

    public function toggle(): void
    {
        $this->server->update(['is_active' => ! $this->server->is_active]);

        $this->toast($this->server->is_active ? __('Monitoring resumed') : __('Monitoring paused'), 'info');
    }

    public function regenerateToken(): void
    {
        $this->server->issueToken();
        $this->server->save();

        $this->toast(__('New token created — reinstall the agent with the new command'), 'info');
    }

    public function delete()
    {
        $name = $this->server->name;
        $this->server->delete();

        $this->flashToast(__('":name" was deleted', ['name' => $name]));

        return $this->redirectRoute('servers.index');
    }

    /** CPU / memory / disk and network series, averaged into at most ~120 points. */
    protected function charts(): array
    {
        $hours = self::RANGES[$this->range]['hours'];
        $format = $hours > 24 ? 'm-d H:i' : 'H:i';

        $rows = $this->server->metrics()
            ->where('recorded_at', '>=', now()->subHours($hours))
            ->orderBy('recorded_at')
            ->toBase()
            ->get(['recorded_at', 'cpu_percent', 'ram_percent', 'disk_percent', 'net_rx_bps', 'net_tx_bps']);

        $size = max(1, (int) ceil($rows->count() / 120));
        $avg = fn ($chunk, $key, $decimals = 1) => ($v = $chunk->avg($key)) === null ? null : round($v, $decimals);

        $points = $rows->chunk($size)->map(fn ($chunk) => [
            'label' => Carbon::parse($chunk->first()->recorded_at)->format($format),
            'cpu' => $avg($chunk, 'cpu_percent'),
            'ram' => $avg($chunk, 'ram_percent'),
            'disk' => $avg($chunk, 'disk_percent'),
            'rx' => $avg($chunk, 'net_rx_bps', 0),
            'tx' => $avg($chunk, 'net_tx_bps', 0),
        ])->values();

        $labels = $points->pluck('label')->all();

        return [
            'usage' => ['labels' => $labels, 'datasets' => [
                ['label' => __('CPU'), 'color' => '#10b981', 'values' => $points->pluck('cpu')->all()],
                ['label' => __('Memory'), 'color' => '#8b5cf6', 'values' => $points->pluck('ram')->all()],
                ['label' => __('Disk'), 'color' => '#f59e0b', 'values' => $points->pluck('disk')->all()],
            ]],
            'network' => ['labels' => $labels, 'datasets' => [
                ['label' => __('Download'), 'color' => '#0ea5e9', 'values' => $points->pluck('rx')->all()],
                ['label' => __('Upload'), 'color' => '#f43f5e', 'values' => $points->pluck('tx')->all()],
            ]],
        ];
    }

    public function render()
    {
        $charts = $this->charts();
        $this->dispatch('server-charts', charts: $charts);

        return view('livewire.servers.show', [
            'charts' => $charts,
            'ranges' => self::RANGES,
            'baseUrl' => rtrim(url('/'), '/'),
        ])->title($this->server->name);
    }
}
