<?php

namespace App\Sites;

use App\Alerting\Alerter;
use App\Enums\MonitorStatus;
use App\Events\SiteReported;
use App\Models\Site;
use App\Models\SiteEvent;
use App\Models\SiteMetric;
use App\Models\SiteRule;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Stores one report from a site (pushed or pulled): its metrics, its events,
 * then checks the alert rules and brings the site back up if it was down.
 *
 * A report is any JSON object. Numbers go under "metrics" (or at the top
 * level), events under "events":
 *
 *   {"metrics": {"orders": {"today": 34}}, "events": [{"level": "error", "title": "Payment failed"}]}
 */
class SiteReportRecorder
{
    /** One stored point per metric per this many seconds; newer values overwrite it. */
    public const POINT_SECONDS = 55;

    public const MAX_EVENTS = 50;

    public const ATTEMPTS = 3;

    public function __construct(private Alerter $alerter) {}

    /** @return array{metrics: int, events: int} */
    public function record(Site $site, array $payload, ?Carbon $at = null): array
    {
        $at ??= now();

        $metricData = array_key_exists('metrics', $payload) && is_array($payload['metrics'])
            ? $payload['metrics']
            : Arr::except($payload, ['events']);

        $values = MetricFlattener::flatten($metricData, Site::MAX_METRICS);
        $events = $this->events($payload['events'] ?? [], $at);

        // One transaction, retried when SQLite is busy (another process writing).
        $stored = DB::transaction(fn () => [
            'metrics' => $this->storeMetrics($site, $values, $at),
            'events' => $this->storeEvents($site, $events),
            'wasDown' => $this->markReceived($site, $at),
            'rules' => $this->checkRules($site, $values),
        ], self::ATTEMPTS);

        // Alerts only once the data is safely stored.
        if ($stored['wasDown']) {
            $this->alerter->siteUp($site);
        }

        foreach ($stored['rules'] as [$rule, $metric, $value, $alerting]) {
            $alerting
                ? $this->alerter->siteRule($site, $rule, $metric, $value)
                : $this->alerter->siteRuleNormal($site, $rule, $metric, $value);
        }

        $this->notifyEvents($site, $stored['events']);

        if (config('pingfox.realtime')) {
            rescue(fn () => event(new SiteReported($site)));
        }

        return ['metrics' => count($values), 'events' => count($stored['events'])];
    }

    /** @param  array<string, float>  $values */
    private function storeMetrics(Site $site, array $values, Carbon $at): int
    {
        if ($values === []) {
            return 0;
        }

        $existing = $site->metrics()->get()->keyBy('key');
        $room = Site::MAX_METRICS - $existing->count();
        $position = (int) $existing->max('position');

        foreach ($values as $key => $value) {
            $metric = $existing->get($key);

            if (! $metric) {
                if ($room-- <= 0) {
                    continue; // limit reached: new keys are ignored, known ones still update
                }

                $metric = $site->metrics()->make(['key' => $key, 'position' => ++$position]);
                $metric->format = str_contains($key, 'percent') ? 'percent' : 'number';
            }

            $metric->previous_value = $metric->last_value;
            $metric->last_value = $value;
            $metric->last_at = $at;

            $recent = $metric->last_point_at && $metric->last_point_at->gt($at->copy()->subSeconds(self::POINT_SECONDS));

            $metric->save();

            if ($recent) {
                $metric->points()->where('recorded_at', $metric->last_point_at)->update(['value' => $value]);
            } else {
                $metric->points()->create(['value' => $value, 'recorded_at' => $at]);
                $metric->forceFill(['last_point_at' => $at])->save();
            }
        }

        return count($values);
    }

    /** @return list<array{level: string, title: string, body: ?string, data: ?array, occurred_at: Carbon}> */
    private function events(mixed $events, Carbon $at): array
    {
        if (! is_array($events)) {
            return [];
        }

        // A single event object is accepted too.
        if (! array_is_list($events)) {
            $events = [$events];
        }

        $out = [];

        foreach (array_slice($events, 0, self::MAX_EVENTS) as $event) {
            if (is_string($event)) {
                $event = ['title' => $event];
            }

            $title = is_array($event) ? trim((string) ($event['title'] ?? $event['message'] ?? '')) : '';

            if ($title === '') {
                continue;
            }

            $level = strtolower((string) ($event['level'] ?? 'info'));
            $occurred = $at;

            if (! empty($event['at']) && is_string($event['at'])) {
                $occurred = rescue(fn () => Carbon::parse($event['at']), $at, false);
                $occurred = $occurred->gt($at) ? $at : $occurred;
            }

            $out[] = [
                'level' => in_array($level, SiteEvent::LEVELS, true) ? $level : 'info',
                'title' => mb_substr($title, 0, 255),
                'body' => isset($event['body']) && is_scalar($event['body']) ? mb_substr((string) $event['body'], 0, 2000) : null,
                'data' => isset($event['data']) && is_array($event['data']) && strlen((string) json_encode($event['data'])) <= 4000 ? $event['data'] : null,
                'occurred_at' => $occurred,
            ];
        }

        return $out;
    }

    /** @return list<SiteEvent> */
    private function storeEvents(Site $site, array $events): array
    {
        return array_map(fn (array $event) => $site->events()->create($event), $events);
    }

    /** @return bool whether the site was down before this report */
    private function markReceived(Site $site, Carbon $at): bool
    {
        $wasDown = $site->status === MonitorStatus::Down;

        $site->forceFill([
            'last_received_at' => $at,
            'consecutive_failures' => 0,
            'last_error' => null,
        ]);

        if ($site->status !== MonitorStatus::Up && $site->status !== MonitorStatus::Paused) {
            $site->status = MonitorStatus::Up;
            $site->status_changed_at = $at;
        }

        $site->save();

        return $wasDown;
    }

    /**
     * Updates each rule's state and returns the ones that started or stopped alerting.
     *
     * @param  array<string, float>  $values
     * @return list<array{0: SiteRule, 1: ?SiteMetric, 2: float, 3: bool}>
     */
    private function checkRules(Site $site, array $values): array
    {
        $rules = $site->rules()->where('is_active', true)->get();
        $changes = [];

        if ($rules->isEmpty()) {
            return [];
        }

        $labels = $site->metrics()->get()->keyBy('key');

        /** @var SiteRule $rule */
        foreach ($rules as $rule) {
            if (! array_key_exists($rule->metric_key, $values)) {
                continue; // this report didn't carry that number
            }

            $value = $values[$rule->metric_key];
            $metric = $labels->get($rule->metric_key);
            $matches = $rule->matches($value);

            if ($matches && ! $rule->is_alerting) {
                $rule->forceFill(['is_alerting' => true, 'last_triggered_at' => now()])->save();
                $changes[] = [$rule, $metric, $value, true];
            } elseif (! $matches && $rule->is_alerting) {
                $rule->forceFill(['is_alerting' => false])->save();
                $changes[] = [$rule, $metric, $value, false];
            }
        }

        return $changes;
    }

    /** @param  list<SiteEvent>  $events */
    private function notifyEvents(Site $site, array $events): void
    {
        foreach ($events as $event) {
            if ($site->notifiesFor($event->level)) {
                $this->alerter->siteEvent($site, $event);
            }
        }
    }
}
