<?php

namespace App\Alerting;

use App\Enums\AlertEvent;
use App\Jobs\SendAlert;
use App\Models\Incident;
use App\Models\Monitor;
use App\Monitoring\CheckResult;

/**
 * Builds alert messages and queues one delivery job per channel, so a slow
 * or broken channel never delays the others (or the checks themselves).
 * Messages use RAQIB_ALERTS_LOCALE, whatever language the viewer picked.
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

    public function send(Monitor $monitor, Alert $alert): void
    {
        foreach ($monitor->alertChannels() as $channel) {
            SendAlert::dispatch($channel, $alert);
        }
    }

    protected function locale(): string
    {
        $locale = (string) config('raqib.alerts_locale', 'en');

        return array_key_exists($locale, config('raqib.locales')) ? $locale : 'en';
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
