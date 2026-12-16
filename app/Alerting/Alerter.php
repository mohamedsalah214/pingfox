<?php

namespace App\Alerting;

use App\Enums\AlertEvent;
use App\Jobs\SendAlert;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\NotificationChannel;
use App\Models\Server;
use App\Models\Site;
use App\Models\SiteEvent;
use App\Models\SiteMetric;
use App\Models\SiteRule;
use App\Monitoring\CheckResult;

/**
 * Builds alert messages and queues one delivery job per channel, so a slow
 * or broken channel never delays the others (or the checks themselves).
 * Messages use PINGFOX_ALERTS_LOCALE, whatever language the viewer picked.
 */
class Alerter
{
    public function monitorDown(Monitor $monitor, CheckResult $result): void
    {
        $this->send($monitor, new Alert(
            AlertEvent::Down,
            $this->t(':name is DOWN', ['name' => $monitor->name]),
            array_values(array_filter([
                $this->t('Target: :target', ['target' => $monitor->target]),
                $result->message ? $this->t('Reason: :reason', ['reason' => $result->message]) : null,
                $this->t('Time: :time', ['time' => now()->format('Y-m-d H:i:s')]),
            ])),
            $this->monitorUrl($monitor),
        ));
    }

    public function monitorRecovered(Monitor $monitor, ?Incident $incident): void
    {
        $this->send($monitor, new Alert(
            AlertEvent::Recovered,
            $this->t(':name is back UP', ['name' => $monitor->name]),
            array_values(array_filter([
                $this->t('Target: :target', ['target' => $monitor->target]),
                $incident ? $this->t('Downtime: :duration', ['duration' => $this->duration($incident)]) : null,
                $monitor->last_response_time_ms !== null
                    ? $this->t('Response time: :ms ms', ['ms' => $monitor->last_response_time_ms])
                    : null,
            ])),
            $this->monitorUrl($monitor),
        ));
    }

    public function sslExpiring(Monitor $monitor, int $daysLeft): void
    {
        $title = $daysLeft < 0
            ? $this->t('The SSL certificate of :name has expired', ['name' => $monitor->name])
            : $this->t('The SSL certificate of :name expires in :days days', ['name' => $monitor->name, 'days' => $daysLeft]);

        $this->send($monitor, new Alert(
            AlertEvent::SslExpiring,
            $title,
            [
                $this->t('Target: :target', ['target' => $monitor->target]),
                $this->t('Expires on: :date', ['date' => $monitor->ssl_expires_at?->format('Y-m-d')]),
            ],
            $this->monitorUrl($monitor),
        ));
    }

    public function domainExpiring(Monitor $monitor, int $daysLeft): void
    {
        $title = $daysLeft < 0
            ? $this->t('The domain :domain has expired', ['domain' => $monitor->domain_name])
            : $this->t('The domain :domain expires in :days days', ['domain' => $monitor->domain_name, 'days' => $daysLeft]);

        $this->send($monitor, new Alert(
            AlertEvent::DomainExpiring,
            $title,
            [
                $this->t('Monitor: :name', ['name' => $monitor->name]),
                $this->t('Expires on: :date', ['date' => $monitor->domain_expires_at?->format('Y-m-d')]),
                $this->t('Renew it at your registrar before it lapses.'),
            ],
            $this->monitorUrl($monitor),
        ));
    }

    public function serverOffline(Server $server): void
    {
        $this->sendToDefaults(new Alert(
            AlertEvent::Down,
            $this->t(':name stopped reporting', ['name' => $server->name]),
            array_values(array_filter([
                $server->hostname ? $this->t('Host: :host', ['host' => $server->hostname]) : null,
                $this->t('Last report: :time', ['time' => $server->last_seen_at?->format('Y-m-d H:i:s')]),
            ])),
            url("/servers/{$server->id}"),
        ));
    }

    public function serverOnline(Server $server): void
    {
        $this->sendToDefaults(new Alert(
            AlertEvent::Recovered,
            $this->t(':name is back online', ['name' => $server->name]),
            array_values(array_filter([
                $server->hostname ? $this->t('Host: :host', ['host' => $server->hostname]) : null,
            ])),
            url("/servers/{$server->id}"),
        ));
    }

    public function serverResource(Server $server, string $resource, float $value, int $threshold): void
    {
        $title = match ($resource) {
            'cpu' => $this->t('High CPU on :name — :value%', ['name' => $server->name, 'value' => round($value)]),
            'ram' => $this->t('High memory usage on :name — :value%', ['name' => $server->name, 'value' => round($value)]),
            default => $this->t('Disk almost full on :name — :value%', ['name' => $server->name, 'value' => round($value)]),
        };

        $this->sendToDefaults(new Alert(
            AlertEvent::Warning,
            $title,
            [$this->t('Threshold: :threshold%', ['threshold' => $threshold])],
            url("/servers/{$server->id}"),
        ));
    }

    public function serverResourceNormal(Server $server, string $resource, float $value): void
    {
        $title = match ($resource) {
            'cpu' => $this->t('CPU on :name is back to normal — :value%', ['name' => $server->name, 'value' => round($value)]),
            'ram' => $this->t('Memory on :name is back to normal — :value%', ['name' => $server->name, 'value' => round($value)]),
            default => $this->t('Disk space on :name is back to normal — :value%', ['name' => $server->name, 'value' => round($value)]),
        };

        $this->sendToDefaults(new Alert(AlertEvent::Recovered, $title, [], url("/servers/{$server->id}")));
    }

    public function siteDown(Site $site, ?string $error): void
    {
        $this->sendToDefaults(new Alert(
            AlertEvent::Down,
            $site->pulls()
                ? $this->t('Pingfox can\'t read the metrics of :name', ['name' => $site->name])
                : $this->t(':name stopped sending data', ['name' => $site->name]),
            array_values(array_filter([
                $site->url ? $this->t('Site: :url', ['url' => $site->url]) : null,
                $error ? $this->t('Reason: :reason', ['reason' => $error]) : null,
                $site->last_received_at ? $this->t('Last data: :time', ['time' => $site->last_received_at->format('Y-m-d H:i:s')]) : null,
            ])),
            url("/sites/{$site->id}"),
        ));
    }

    public function siteUp(Site $site): void
    {
        $this->sendToDefaults(new Alert(
            AlertEvent::Recovered,
            $this->t(':name is sending data again', ['name' => $site->name]),
            [],
            url("/sites/{$site->id}"),
        ));
    }

    public function siteRule(Site $site, SiteRule $rule, ?SiteMetric $metric, float $value): void
    {
        $label = $metric?->name() ?? $rule->metric_key;

        $this->sendToDefaults(new Alert(
            AlertEvent::Warning,
            $this->t(':site — :metric is :value', ['site' => $site->name, 'metric' => $label, 'value' => $metric?->display($value) ?? $value]),
            [$this->t('Rule: :rule', ['rule' => $rule->describe($label)])],
            url("/sites/{$site->id}"),
        ));
    }

    public function siteRuleNormal(Site $site, SiteRule $rule, ?SiteMetric $metric, float $value): void
    {
        $label = $metric?->name() ?? $rule->metric_key;

        $this->sendToDefaults(new Alert(
            AlertEvent::Recovered,
            $this->t(':site — :metric is back to normal (:value)', ['site' => $site->name, 'metric' => $label, 'value' => $metric?->display($value) ?? $value]),
            [$this->t('Rule: :rule', ['rule' => $rule->describe($label)])],
            url("/sites/{$site->id}"),
        ));
    }

    public function siteEvent(Site $site, SiteEvent $event): void
    {
        $this->sendToDefaults(new Alert(
            $event->level === 'error' ? AlertEvent::Down : AlertEvent::Warning,
            $site->name.': '.$event->title,
            array_values(array_filter([$event->body ? mb_substr($event->body, 0, 500) : null])),
            url("/sites/{$site->id}"),
        ));
    }

    /** Server alerts go to the default channels (or every active one when none is default). */
    public function sendToDefaults(Alert $alert): void
    {
        $channels = NotificationChannel::query()->where('is_active', true)->where('is_default', true)->get();

        if ($channels->isEmpty()) {
            $channels = NotificationChannel::query()->where('is_active', true)->get();
        }

        foreach ($channels as $channel) {
            SendAlert::dispatch($channel, $alert);
        }
    }

    public function send(Monitor $monitor, Alert $alert): void
    {
        foreach ($monitor->alertChannels() as $channel) {
            SendAlert::dispatch($channel, $alert);
        }
    }

    protected function locale(): string
    {
        $locale = (string) config('pingfox.alerts_locale', 'en');

        return array_key_exists($locale, config('pingfox.locales')) ? $locale : 'en';
    }

    /** Translate into the alerts language. */
    protected function t(string $key, array $replace = []): string
    {
        return __($key, $replace, $this->locale());
    }

    protected function duration(Incident $incident): string
    {
        return $incident->started_at->locale($this->locale())->diffForHumans(
            $incident->resolved_at ?? now(),
            \Carbon\CarbonInterface::DIFF_ABSOLUTE,
            false,
            2,
        );
    }

    protected function monitorUrl(Monitor $monitor): string
    {
        return url("/monitors/{$monitor->id}");
    }
}
