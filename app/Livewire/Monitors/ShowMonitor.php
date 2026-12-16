<?php

namespace App\Livewire\Monitors;

use App\Livewire\Concerns\LiveUpdates;
use App\Livewire\Concerns\Toasts;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use App\Monitoring\MonitorRunner;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ShowMonitor extends Component
{
    use LiveUpdates, Toasts, WithPagination;

    public Monitor $monitor;

    public string $range = '24h';

    /** @var array<string, array{label: string, hours: int}> */
    public const RANGES = [
        '1h' => ['label' => '1h', 'hours' => 1],
        '24h' => ['label' => '24h', 'hours' => 24],
        '7d' => ['label' => '7d', 'hours' => 168],
    ];

    public function mount(Monitor $monitor): void
    {
        $this->monitor = $monitor;
    }

    public function setRange(string $range): void
    {
        if (array_key_exists($range, self::RANGES)) {
            $this->range = $range;
        }
    }

    public function checkNow(): void
    {
        // A cron job monitor is never called: it waits for its job.
        if ($this->monitor->isPush()) {
            return;
        }

        if ($this->monitor->inMaintenance()) {
            $this->toast(__('In maintenance — not checked until the window ends'), 'info');

            return;
        }

        $result = app(MonitorRunner::class)->run($this->monitor);
        $this->monitor->refresh();

        $result->isUp
            ? $this->toast(__('It\'s up — :ms ms', ['ms' => $result->responseTimeMs]))
            : $this->toast(__('Not responding: :reason', ['reason' => $result->message]), 'danger');
    }

    public function toggle(): void
    {
        $this->monitor->update(['is_active' => ! $this->monitor->is_active]);

        $this->toast($this->monitor->is_active ? __('Monitoring resumed') : __('Monitoring paused'), 'info');
    }

    public function regeneratePushToken(): void
    {
        if (! $this->monitor->isPush()) {
            return;
        }

        $this->monitor->issuePushToken();
        $this->monitor->save();

        $this->toast(__('New push URL created — update it in your job'), 'info');
    }

    public function delete()
    {
        $name = $this->monitor->name;
        $this->monitor->delete();

        $this->flashToast(__('":name" was deleted', ['name' => $name]));

        return $this->redirectRoute('monitors.index');
    }

    /** Response-time series, averaged into at most ~120 points. */
    protected function chartData(): array
    {
        $hours = self::RANGES[$this->range]['hours'];
        $format = $hours > 24 ? 'm-d H:i' : 'H:i';

        $beats = $this->monitor->heartbeats()
            ->where('checked_at', '>=', now()->subHours($hours))
            ->orderBy('checked_at')
            ->toBase()
            ->get(['checked_at', 'response_time_ms', 'is_up']);

        $size = max(1, (int) ceil($beats->count() / 120));

        $points = $beats->chunk($size)->map(function ($chunk) use ($format) {
            $up = $chunk->filter(fn ($beat) => $beat->is_up && $beat->response_time_ms !== null);

            return [
                'label' => Carbon::parse($chunk->first()->checked_at)->format($format),
                'value' => $up->isEmpty() ? null : (int) round($up->avg('response_time_ms')),
            ];
        })->values();

        return [
            'labels' => $points->pluck('label')->all(),
            'values' => $points->pluck('value')->all(),
        ];
    }

    public function render()
    {
        $chart = $this->chartData();
        $this->dispatch('chart-data', chart: $chart);

        $pushUrl = $this->monitor->pushUrl();

        return view('livewire.monitors.show', [
            'maintenance' => MaintenanceWindow::query()->active()->covering($this->monitor)->orderBy('ends_at')->first(),
            'chart' => $chart,
            'push' => $pushUrl ? [
                'url' => $pushUrl,
                'cron' => '*/5 * * * * /path/to/your-job.sh && curl -fsS -m 10 --retry 3 "'.$pushUrl.'" > /dev/null'."\n".'# report a failed run:'."\n".'*/5 * * * * /path/to/your-job.sh || curl -fsS -m 10 "'.$pushUrl.'?status=down&msg=Job+failed" > /dev/null',
                'laravel' => "// routes/console.php\nSchedule::command('backup:run')\n    ->daily()\n    ->pingOnSuccess('{$pushUrl}')\n    ->pingOnFailure('{$pushUrl}?status=down');",
                'powershell' => "# At the end of a scheduled task:\nInvoke-RestMethod -Uri '{$pushUrl}' -TimeoutSec 10",
            ] : null,
            'ranges' => self::RANGES,
            'uptime' => [
                __('24 hours') => $this->monitor->uptimePercentage(24),
                __('7 days') => $this->monitor->uptimePercentage(24 * 7),
                __('30 days') => $this->monitor->uptimePercentage(24 * 30),
            ],
            'incidents' => $this->monitor->incidents()->latest('started_at')->limit(8)->get(),
            'timeline' => $this->monitor->heartbeats()->latest('checked_at')->limit(90)->get(['id', 'is_up', 'response_time_ms', 'message', 'checked_at'])->reverse()->values(),
            'heartbeats' => $this->monitor->heartbeats()->latest('checked_at')->paginate(15, pageName: 'beats'),
        ])->title($this->monitor->name);
    }
}
