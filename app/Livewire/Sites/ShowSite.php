<?php

namespace App\Livewire\Sites;

use App\Livewire\Concerns\LiveUpdates;
use App\Livewire\Concerns\Toasts;
use App\Models\Site;
use App\Models\SiteMetric;
use App\Models\SiteMetricPoint;
use App\Models\SiteRule;
use App\Sites\SitePuller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ShowSite extends Component
{
    use LiveUpdates, Toasts;

    public const RANGES = [
        '24h' => ['label' => '24h', 'hours' => 24],
        '7d' => ['label' => '7d', 'hours' => 168],
        '30d' => ['label' => '30d', 'hours' => 720],
    ];

    public const COLORS = ['#10b981', '#0ea5e9', '#8b5cf6', '#f59e0b'];

    public const SPARK_LIMIT = 24;

    public Site $site;

    public string $range = '24h';

    /** Metric keys drawn on the big chart (up to four). */
    public array $chartKeys = [];

    public string $eventFilter = 'all';

    // Metric being edited
    public ?int $editingId = null;

    public string $metricLabel = '';

    public string $metricFormat = 'number';

    public string $metricUnit = '';

    public bool $metricPinned = false;

    public bool $metricHidden = false;

    // New alert rule
    public string $ruleKey = '';

    public string $ruleOperator = '<';

    public $ruleThreshold = '';

    protected function liveEvents(): array
    {
        return ['.site.reported'];
    }

    public function mount(Site $site): void
    {
        $this->site = $site;

        $first = $site->metrics()->where('is_hidden', false)->orderByDesc('is_pinned')->orderBy('position')->first();
        $this->chartKeys = $first ? [$first->key] : [];
        $this->ruleKey = (string) $first?->key;
    }

    public function setRange(string $range): void
    {
        if (array_key_exists($range, self::RANGES)) {
            $this->range = $range;
        }
    }

    public function toggleChart(string $key): void
    {
        if (in_array($key, $this->chartKeys, true)) {
            $this->chartKeys = array_values(array_diff($this->chartKeys, [$key]));

            return;
        }

        $this->chartKeys = array_slice([...$this->chartKeys, $key], -count(self::COLORS));
    }

    public function setEvents(string $filter): void
    {
        $this->eventFilter = $filter === 'problems' ? 'problems' : 'all';
    }

    public function pullNow(): void
    {
        $puller = app(SitePuller::class);

        if (! $this->site->pulls()) {
            return;
        }

        $result = $puller->pull($this->site);
        $this->site->refresh();

        $result['ok']
            ? $this->toast(trans_choice('{0} Pulled — no numbers found|{1} Pulled :count number|[2,*] Pulled :count numbers', $result['metrics']))
            : $this->toast(__('Could not read the metrics URL: :error', ['error' => $result['error']]), 'error');
    }

    public function toggle(): void
    {
        $this->site->update(['is_active' => ! $this->site->is_active]);

        $this->toast($this->site->is_active ? __('Monitoring resumed') : __('Monitoring paused'), 'info');
    }

    public function regenerateToken(): void
    {
        $this->site->issueToken();
        $this->site->save();

        $this->toast(__('New token created — update it in your site'), 'info');
    }

    public function delete()
    {
        $name = $this->site->name;
        $this->site->delete();

        $this->flashToast(__('":name" was deleted', ['name' => $name]));

        return $this->redirectRoute('sites.index');
    }

    // ---- Metrics ------------------------------------------------------

    public function editMetric(int $id): void
    {
        $metric = $this->metric($id);

        $this->editingId = $metric->id;
        $this->metricLabel = $metric->name();
        $this->metricFormat = $metric->format;
        $this->metricUnit = (string) $metric->unit;
        $this->metricPinned = $metric->is_pinned;
        $this->metricHidden = $metric->is_hidden;
        $this->resetErrorBag();
    }

    public function cancelMetric(): void
    {
        $this->editingId = null;
    }

    public function saveMetric(): void
    {
        $data = $this->validate([
            'metricLabel' => ['required', 'string', 'max:100'],
            'metricFormat' => ['required', 'in:'.implode(',', SiteMetric::FORMATS)],
            'metricUnit' => ['nullable', 'string', 'max:20'],
            'metricPinned' => ['boolean'],
            'metricHidden' => ['boolean'],
        ], [], ['metricLabel' => __('name'), 'metricUnit' => __('unit')]);

        $metric = $this->metric($this->editingId);
        $metric->update([
            'label' => $data['metricLabel'] === SiteMetric::labelFromKey($metric->key) ? null : $data['metricLabel'],
            'format' => $data['metricFormat'],
            'unit' => $data['metricUnit'] ?: null,
            'is_pinned' => $data['metricPinned'],
            'is_hidden' => $data['metricHidden'],
        ]);

        $this->editingId = null;
        $this->toast(__('Saved'));
    }

    public function togglePin(int $id): void
    {
        $metric = $this->metric($id);
        $metric->update(['is_pinned' => ! $metric->is_pinned]);
    }

    public function deleteMetric(int $id): void
    {
        $metric = $this->metric($id);
        $metric->delete();

        $this->chartKeys = array_values(array_diff($this->chartKeys, [$metric->key]));
        $this->editingId = null;
        $this->toast(__('Metric deleted — it comes back if the site sends it again'), 'info');
    }

    protected function metric(?int $id): SiteMetric
    {
        return $this->site->metrics()->whereKey($id)->firstOrFail();
    }

    // ---- Alert rules --------------------------------------------------

    public function addRule(): void
    {
        $data = $this->validate([
            'ruleKey' => ['required', 'string', 'max:150'],
            'ruleOperator' => ['required', 'in:'.implode(',', SiteRule::OPERATORS)],
            'ruleThreshold' => ['required', 'numeric'],
        ], [], ['ruleKey' => __('metric'), 'ruleThreshold' => __('value')]);

        $this->site->rules()->create([
            'metric_key' => $data['ruleKey'],
            'operator' => $data['ruleOperator'],
            'threshold' => (float) $data['ruleThreshold'],
        ]);

        $this->ruleThreshold = '';
        $this->toast(__('Alert rule added'));
    }

    public function toggleRule(int $id): void
    {
        $rule = $this->site->rules()->whereKey($id)->firstOrFail();
        $rule->update(['is_active' => ! $rule->is_active]);

        if (! $rule->is_active) {
            $rule->forceFill(['is_alerting' => false])->save();
        }
    }

    public function deleteRule(int $id): void
    {
        $this->site->rules()->whereKey($id)->delete();
        $this->toast(__('Alert rule deleted'), 'info');
    }

    // ---- Data for the page ----------------------------------------------

    /**
     * Last-24h series (24 hourly buckets) and the value 24h ago, for the
     * first metrics on the page, from one query.
     *
     * @return array{spark: array<int, list<?float>>, dayAgo: array<int, float>}
     */
    protected function daySeries(Collection $metrics): array
    {
        $ids = $metrics->take(self::SPARK_LIMIT)->pluck('id');
        $start = now()->subDay();

        $points = SiteMetricPoint::query()
            ->whereIn('site_metric_id', $ids)
            ->where('recorded_at', '>=', $start)
            ->orderBy('recorded_at')
            ->toBase()
            ->get(['site_metric_id', 'value', 'recorded_at'])
            ->groupBy('site_metric_id');

        $spark = [];
        $dayAgo = [];

        foreach ($points as $id => $rows) {
            $buckets = array_fill(0, 24, []);

            foreach ($rows as $row) {
                $slot = min(23, max(0, intdiv(Carbon::parse($row->recorded_at)->getTimestamp() - $start->getTimestamp(), 3600)));
                $buckets[$slot][] = (float) $row->value;
            }

            $spark[$id] = array_map(fn ($b) => $b === [] ? null : array_sum($b) / count($b), $buckets);
            $dayAgo[$id] = (float) $rows->first()->value;
        }

        return ['spark' => $spark, 'dayAgo' => $dayAgo];
    }

    /** The big chart: the chosen metrics averaged into ~120 time slots. */
    protected function chart(Collection $metrics): array
    {
        $hours = self::RANGES[$this->range]['hours'];
        $chosen = $metrics->whereIn('key', $this->chartKeys)->values();
        $start = now()->subHours($hours);
        $slots = 120;
        $slotSeconds = max(60, (int) ceil($hours * 3600 / $slots));
        $format = $hours > 24 ? 'm-d H:i' : 'H:i';

        $labels = [];
        for ($i = 0; $i < $slots; $i++) {
            $labels[] = $start->copy()->addSeconds($i * $slotSeconds)->format($format);
        }

        $points = $chosen->isEmpty() ? collect() : SiteMetricPoint::query()
            ->whereIn('site_metric_id', $chosen->pluck('id'))
            ->where('recorded_at', '>=', $start)
            ->toBase()
            ->get(['site_metric_id', 'value', 'recorded_at'])
            ->groupBy('site_metric_id');

        $datasets = $chosen->map(function (SiteMetric $metric, int $i) use ($points, $start, $slotSeconds, $slots) {
            $buckets = array_fill(0, $slots, []);

            foreach ($points->get($metric->id, []) as $row) {
                $slot = intdiv(Carbon::parse($row->recorded_at)->getTimestamp() - $start->getTimestamp(), $slotSeconds);
                $buckets[min($slots - 1, max(0, $slot))][] = (float) $row->value;
            }

            return [
                'label' => $metric->name(),
                'color' => self::COLORS[$i % count(self::COLORS)],
                'values' => array_map(fn ($b) => $b === [] ? null : round(array_sum($b) / count($b), 2), $buckets),
            ];
        })->all();

        return ['labels' => $labels, 'datasets' => $datasets];
    }

    public function render()
    {
        $all = $this->site->metrics()->get();
        $visible = $all->where('is_hidden', false)->sortByDesc('is_pinned')->values();
        $series = $this->daySeries($visible);
        $chart = $this->chart($all);

        $this->dispatch('site-chart', chart: $chart);

        $events = $this->site->events()
            ->when($this->eventFilter === 'problems', fn ($q) => $q->whereIn('level', ['warning', 'error']))
            ->limit(30)
            ->get();

        return view('livewire.sites.show', [
            'metrics' => $visible,
            'hidden' => $all->where('is_hidden', true)->values(),
            'allMetrics' => $all,
            'series' => $series,
            'chart' => $chart,
            'colors' => collect($this->chartKeys)->values()->flip()->map(fn ($i) => self::COLORS[$i % count(self::COLORS)]),
            'events' => $events,
            'rules' => $this->site->rules()->get(),
            'ranges' => self::RANGES,
            'baseUrl' => rtrim(url('/'), '/'),
        ])->title($this->site->name);
    }
}
