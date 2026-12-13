<?php

namespace App\Livewire;

use App\Enums\MonitorStatus;
use App\Livewire\Concerns\Toasts;
use App\Models\Incident;
use App\Models\Monitor;
use App\Monitoring\MonitorRunner;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('المراقبات')]
class Dashboard extends Component
{
    use Toasts;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    public function checkNow(int $id): void
    {
        $monitor = Monitor::findOrFail($id);
        $result = app(MonitorRunner::class)->run($monitor);

        $result->isUp
            ? $this->toast("«{$monitor->name}» يعمل ({$result->responseTimeMs}ms)")
            : $this->toast("«{$monitor->name}» لا يستجيب: {$result->message}", 'danger');
    }

    public function toggle(int $id): void
    {
        $monitor = Monitor::findOrFail($id);
        $monitor->update(['is_active' => ! $monitor->is_active]);

        $this->toast($monitor->is_active ? 'تم استئناف المراقبة' : 'تم إيقاف المراقبة مؤقتًا', 'info');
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
            ->pluck('total', 'status');

        return view('livewire.dashboard', [
            'monitors' => $monitors,
            'stats' => [
                'up' => (int) ($counts[MonitorStatus::Up->value] ?? 0),
                'down' => (int) ($counts[MonitorStatus::Down->value] ?? 0),
                'paused' => (int) ($counts[MonitorStatus::Paused->value] ?? 0) + (int) ($counts[MonitorStatus::Pending->value] ?? 0),
                'incidents' => Incident::query()->whereNull('resolved_at')->count(),
                'total' => (int) $counts->sum(),
            ],
            'statusOptions' => MonitorStatus::options(),
        ]);
    }
}
