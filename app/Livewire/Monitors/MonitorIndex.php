<?php

namespace App\Livewire\Monitors;

use App\Enums\MonitorStatus;
use App\Livewire\Concerns\LiveUpdates;
use App\Livewire\Concerns\Toasts;
use App\Models\Heartbeat;
use App\Models\Incident;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use App\Monitoring\MonitorRunner;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class MonitorIndex extends Component
{
    use LiveUpdates, Toasts;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    public function setStatus(string $status): void
    {
        $this->status = array_key_exists($status, MonitorStatus::options()) ? $status : '';
    }

    public function checkNow(int $id): void
    {
        $monitor = Monitor::findOrFail($id);

        // A cron job monitor is never called: it waits for its job.
        if ($monitor->isPush()) {
            return;
        }

        if ($monitor->inMaintenance()) {
            $this->toast(__('In maintenance — not checked until the window ends'), 'info');

            return;
        }

        $result = app(MonitorRunner::class)->run($monitor);

        $result->isUp
            ? $this->toast(__('":name" is up — :ms ms', ['name' => $monitor->name, 'ms' => $result->responseTimeMs]))
            : $this->toast(__('":name" is not responding: :reason', ['name' => $monitor->name, 'reason' => $result->message]), 'danger');
    }

    public function toggle(int $id): void
    {
        $monitor = Monitor::findOrFail($id);
        $monitor->update(['is_active' => ! $monitor->is_active]);

        $this->toast($monitor->is_active
            ? __('":name" resumed', ['name' => $monitor->name])
            : __('":name" paused', ['name' => $monitor->name]), 'info');
    }

    public function render()
    {
        $monitors = Monitor::query()
            ->withUptime(24)
            ->with(['heartbeats' => fn ($q) => $q->latest('checked_at')->limit(30)])
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('url', 'like', $term)
                    ->orWhere('host', 'like', $term));
            })
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->orderByRaw("CASE status WHEN 'down' THEN 0 WHEN 'pending' THEN 1 WHEN 'up' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get();

        $counts = Monitor::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->toBase()
            ->pluck('total', 'status')
            ->map(fn ($n) => (int) $n);

        $day = Heartbeat::query()
            ->where('checked_at', '>=', now()->subDay())
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN is_up THEN 1 ELSE 0 END) as up, AVG(CASE WHEN is_up THEN response_time_ms END) as avg_ms')
            ->toBase()
            ->first();

        return view('livewire.monitors.index', [
            'monitors' => $monitors,
            'maintenance' => MaintenanceWindow::coverage(),
            'counts' => $counts,
            'total' => $counts->sum(),
            'stats' => [
                'uptime' => $day && $day->total ? round($day->up / $day->total * 100, 2) : null,
                'avg_ms' => $day && $day->avg_ms !== null ? (int) round($day->avg_ms) : null,
                'checks' => (int) ($day->total ?? 0),
                'incidents' => Incident::query()->whereNull('resolved_at')->count(),
                'ssl_soon' => Monitor::query()
                    ->where('is_active', true)
                    ->whereNotNull('ssl_expires_at')
                    ->where('ssl_expires_at', '<=', now()->addDays(14))
                    ->count(),
            ],
        ])->title(__('Monitors'));
    }
}
