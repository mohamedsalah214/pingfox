<?php

namespace App\Livewire;

use App\Enums\MonitorStatus;
use App\Livewire\Concerns\LiveUpdates;
use App\Models\Heartbeat;
use App\Models\Incident;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use App\Models\Server;
use App\Models\Site;
use App\Models\SiteEvent;
use App\Models\SiteRule;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * One page for everything: monitors, servers and sites, what needs attention
 * right now, and what happened lately.
 */
#[Layout('layouts.app')]
class Dashboard extends Component
{
    use LiveUpdates;

    protected function liveEvents(): array
    {
        return ['.monitor.checked', '.server.reported', '.site.reported'];
    }

    public function render()
    {
        $monitors = Monitor::query()
            ->withUptime(24)
            ->with(['heartbeats' => fn ($q) => $q->latest('checked_at')->limit(30)])
            ->orderByRaw("CASE status WHEN 'down' THEN 0 WHEN 'pending' THEN 1 WHEN 'up' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get();

        $servers = Server::query()
            ->orderByRaw("CASE status WHEN 'down' THEN 0 WHEN 'pending' THEN 1 WHEN 'up' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get();

        $sites = Site::query()
            ->with(['metrics' => fn ($q) => $q->where('is_hidden', false)])
            ->orderByRaw("CASE status WHEN 'down' THEN 0 WHEN 'pending' THEN 1 WHEN 'up' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get();

        $day = Heartbeat::query()
            ->where('checked_at', '>=', now()->subDay())
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN is_up THEN 1 ELSE 0 END) as up, AVG(CASE WHEN is_up THEN response_time_ms END) as avg_ms')
            ->toBase()
            ->first();

        $openIncidents = Incident::query()->whereNull('resolved_at')->count();
        $coverage = MaintenanceWindow::coverage();
        $attention = $this->attention($monitors, $servers, $sites, $coverage);

        return view('livewire.dashboard', [
            'monitors' => $monitors,
            'servers' => $servers,
            'sites' => $sites,
            'attention' => $attention,
            'coverage' => $coverage,
            'maintenance' => MaintenanceWindow::query()->active()->orderBy('ends_at')->get(),
            'activity' => $this->activity(),
            'empty' => $monitors->isEmpty() && $servers->isEmpty() && $sites->isEmpty(),
            'summary' => [
                'monitors' => $this->countByStatus($monitors),
                'servers' => $this->countByStatus($servers),
                'sites' => $this->countByStatus($sites),
                'uptime' => $day && $day->total ? round($day->up / $day->total * 100, 2) : null,
                'avg_ms' => $day && $day->avg_ms !== null ? (int) round($day->avg_ms) : null,
                'incidents' => $openIncidents,
            ],
            // Up to three numbers per site: pinned ones first, then the first reported.
            'highlights' => $sites->mapWithKeys(fn (Site $site) => [$site->id => $site->metrics
                ->sortByDesc('is_pinned')
                ->take(3)
                ->values()]),
        ])->title(__('Dashboard'));
    }

    /** @return array{total: int, up: int, down: int, other: int} */
    protected function countByStatus(Collection $items): array
    {
        $up = $items->where('status', MonitorStatus::Up)->count();
        $down = $items->where('status', MonitorStatus::Down)->count();

        return ['total' => $items->count(), 'up' => $up, 'down' => $down, 'other' => $items->count() - $up - $down];
    }

    /**
     * Everything that is wrong right now, worst first.
     *
     * @return Collection<int, array{level: string, icon: string, title: string, detail: ?string, since: ?\Carbon\CarbonInterface, url: string}>
     */
    protected function attention(Collection $monitors, Collection $servers, Collection $sites, array $coverage): Collection
    {
        $items = collect();

        foreach ($monitors->where('is_active', true) as $monitor) {
            // Expected downtime during maintenance is not a problem.
            if ($monitor->status === MonitorStatus::Down && ! $monitor->inMaintenance($coverage)) {
                $items->push([
                    'level' => 'error',
                    'icon' => $monitor->type->icon(),
                    'title' => __(':name is down', ['name' => $monitor->name]),
                    'detail' => $monitor->last_message,
                    'since' => $monitor->status_changed_at,
                    'url' => route('monitors.show', $monitor),
                ]);
            }

            $domainDays = $monitor->domainHost() && $monitor->domain_alert_days > 0 ? $monitor->domainDaysLeft() : null;

            if ($domainDays !== null && $domainDays <= $monitor->domain_alert_days) {
                $items->push([
                    'level' => $domainDays <= 7 ? 'error' : 'warning',
                    'icon' => 'bi-globe2',
                    'title' => __('Domain :domain expires soon', ['domain' => $monitor->domain_name]),
                    'detail' => trans_choice('{0} Expires today|{1} :count day left|[2,*] :count days left', max($domainDays, 0)),
                    'since' => null,
                    'url' => route('monitors.show', $monitor),
                ]);
            }

            $days = $monitor->sslDaysLeft();

            if ($days !== null && $days <= 14) {
                $items->push([
                    'level' => $days <= 3 ? 'error' : 'warning',
                    'icon' => 'bi-shield-lock',
                    'title' => __('SSL certificate of :name expires soon', ['name' => $monitor->name]),
                    'detail' => trans_choice('{0} Expires today|{1} :count day left|[2,*] :count days left', max($days, 0)),
                    'since' => null,
                    'url' => route('monitors.show', $monitor),
                ]);
            }
        }

        foreach ($servers->where('is_active', true) as $server) {
            if ($server->status === MonitorStatus::Down) {
                $items->push([
                    'level' => 'error',
                    'icon' => $server->osIcon(),
                    'title' => __(':name stopped reporting', ['name' => $server->name]),
                    'detail' => $server->last_seen_at ? __('Last seen :ago', ['ago' => $server->last_seen_at->diffForHumans()]) : null,
                    'since' => $server->status_changed_at,
                    'url' => route('servers.show', $server),
                ]);

                continue;
            }

            foreach (['cpu' => __('CPU'), 'ram' => __('Memory'), 'disk' => __('Disk')] as $key => $label) {
                if ($server->{$key.'_alerting'}) {
                    $items->push([
                        'level' => 'warning',
                        'icon' => 'bi-speedometer',
                        'title' => __(':resource on :name is high', ['resource' => $label, 'name' => $server->name]),
                        'detail' => rtrim(rtrim(number_format((float) $server->{$key.'_percent'}, 1), '0'), '.').'%',
                        'since' => null,
                        'url' => route('servers.show', $server),
                    ]);
                }
            }
        }

        foreach ($sites->where('is_active', true) as $site) {
            if ($site->status === MonitorStatus::Down) {
                $items->push([
                    'level' => 'error',
                    'icon' => 'bi-window-stack',
                    'title' => __(':name stopped sending data', ['name' => $site->name]),
                    'detail' => $site->last_error,
                    'since' => $site->status_changed_at,
                    'url' => route('sites.show', $site),
                ]);
            }
        }

        SiteRule::query()
            ->with('site')
            ->where('is_active', true)
            ->where('is_alerting', true)
            ->get()
            ->filter(fn (SiteRule $rule) => $rule->site?->is_active)
            ->each(function (SiteRule $rule) use ($items, $sites) {
                $site = $sites->firstWhere('id', $rule->site_id) ?? $rule->site;
                $metric = $site->metrics->firstWhere('key', $rule->metric_key);

                $items->push([
                    'level' => 'warning',
                    'icon' => 'bi-bell',
                    'title' => $site->name.': '.$rule->describe($metric?->name()),
                    'detail' => $metric ? __('Now: :value', ['value' => $metric->display()]) : null,
                    'since' => $rule->last_triggered_at,
                    'url' => route('sites.show', $site),
                ]);
            });

        return $items
            ->sortBy(fn (array $item) => $item['level'] === 'error' ? 0 : 1)
            ->values();
    }

    /**
     * The latest incidents and site events, newest first.
     *
     * @return Collection<int, array{level: string, title: string, detail: ?string, at: \Carbon\CarbonInterface, url: ?string}>
     */
    protected function activity(int $limit = 10): Collection
    {
        $incidents = Incident::query()
            ->with('monitor')
            ->latest('started_at')
            ->limit($limit)
            ->get()
            ->flatMap(function (Incident $incident) {
                $name = $incident->monitor?->name ?? __('Deleted monitor');
                $url = $incident->monitor ? route('monitors.show', $incident->monitor) : null;

                $rows = [[
                    'level' => 'error',
                    'title' => __(':name went down', ['name' => $name]),
                    'detail' => $incident->reason,
                    'at' => $incident->started_at,
                    'url' => $url,
                ]];

                if ($incident->resolved_at) {
                    $rows[] = [
                        'level' => 'success',
                        'title' => __(':name is back up', ['name' => $name]),
                        'detail' => __('Down for :duration', ['duration' => $incident->duration_label]),
                        'at' => $incident->resolved_at,
                        'url' => $url,
                    ];
                }

                return $rows;
            });

        $events = SiteEvent::query()
            ->with('site')
            ->latest('occurred_at')
            ->limit($limit)
            ->get()
            ->map(fn (SiteEvent $event) => [
                'level' => $event->level,
                'title' => ($event->site ? $event->site->name.': ' : '').$event->title,
                'detail' => $event->body,
                'at' => $event->occurred_at,
                'url' => $event->site ? route('sites.show', $event->site) : null,
            ]);

        return $incidents
            ->concat($events)
            ->sortByDesc(fn (array $row) => $row['at']->getTimestamp())
            ->take($limit)
            ->values();
    }
}
