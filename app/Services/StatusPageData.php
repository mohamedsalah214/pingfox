<?php

namespace App\Services;

use App\Enums\MonitorStatus;
use App\Models\Heartbeat;
use App\Models\Monitor;
use App\Models\StatusPage;
use Illuminate\Support\Facades\Cache;

/**
 * Public data for a status page. It never exposes monitor targets
 * (URLs, hosts, ports) — only names, states and uptime.
 */
class StatusPageData
{
    public function build(StatusPage $page): array
    {
        $data = $this->cached($page);

        // Labels follow the visitor's language, so they are added after the cache.
        $data['monitors'] = array_map(fn (array $monitor) => [
            ...$monitor,
            'status_label' => MonitorStatus::from($monitor['status'])->label(),
        ], $data['monitors']);

        return $data;
    }

    protected function cached(StatusPage $page): array
    {
        return Cache::remember($page->cacheKey(), now()->addMinute(), function () use ($page) {
            $days = max(1, (int) config('pingfox.status_page_days', 90));
            $start = now()->startOfDay()->subDays($days - 1);

            $monitors = $page->monitors()
                ->orderBy('name')
                ->get()
                ->map(fn (Monitor $monitor) => $this->monitorData($monitor, $start, $days))
                ->all();

            return [
                'title' => $page->title,
                'description' => $page->description,
                'overall' => $this->overallStatus($monitors),
                'days' => $days,
                'monitors' => $monitors,
                'generated_at' => now()->toIso8601String(),
            ];
        });
    }

    protected function monitorData(Monitor $monitor, $start, int $days): array
    {
        $rows = Heartbeat::query()
            ->where('monitor_id', $monitor->id)
            ->where('checked_at', '>=', $start)
            ->selectRaw('DATE(checked_at) as day, COUNT(*) as total, SUM(CASE WHEN is_up THEN 1 ELSE 0 END) as up')
            ->groupByRaw('DATE(checked_at)')
            ->toBase()
            ->get()
            ->keyBy('day');

        $bars = [];
        $totalAll = 0;
        $upAll = 0;

        for ($i = 0; $i < $days; $i++) {
            $date = $start->copy()->addDays($i)->toDateString();
            $row = $rows->get($date);
            $total = $row ? (int) $row->total : 0;
            $up = $row ? (int) $row->up : 0;

            $totalAll += $total;
            $upAll += $up;

            $bars[] = [
                'date' => $date,
                'uptime' => $total ? round($up / $total * 100, 2) : null,
            ];
        }

        return [
            'name' => $monitor->name,
            'status' => $monitor->status->value,
            'uptime' => $totalAll ? round($upAll / $totalAll * 100, 2) : null,
            'response_time_ms' => $monitor->last_response_time_ms,
            'bars' => $bars,
        ];
    }

    /** "up", "down", "degraded" or "unknown" — paused monitors are ignored. */
    protected function overallStatus(array $monitors): string
    {
        $statuses = collect($monitors)
            ->pluck('status')
            ->reject(fn ($status) => $status === MonitorStatus::Paused->value);

        if ($statuses->isEmpty()) {
            return 'unknown';
        }

        if ($statuses->every(fn ($status) => $status === MonitorStatus::Down->value)) {
            return 'down';
        }

        if ($statuses->contains(MonitorStatus::Down->value)) {
            return 'degraded';
        }

        return $statuses->every(fn ($status) => $status === MonitorStatus::Up->value) ? 'up' : 'unknown';
    }
}
