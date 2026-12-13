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
 */
class Alerter
{
    public function monitorDown(Monitor $monitor, CheckResult $result): void
    {
        $this->send($monitor, new Alert(
            AlertEvent::Down,
            "«{$monitor->name}» لا يستجيب",
            array_values(array_filter([
                'الهدف: '.$monitor->target,
                $result->message ? 'السبب: '.$result->message : null,
                'الوقت: '.now()->format('Y-m-d H:i:s'),
            ])),
            $this->monitorUrl($monitor),
        ));
    }

    public function monitorRecovered(Monitor $monitor, ?Incident $incident): void
    {
        $this->send($monitor, new Alert(
            AlertEvent::Recovered,
            "«{$monitor->name}» عاد للعمل",
            array_values(array_filter([
                'الهدف: '.$monitor->target,
                $incident ? 'مدة التوقف: '.$incident->duration_label : null,
                $monitor->last_response_time_ms !== null ? "زمن الاستجابة: {$monitor->last_response_time_ms}ms" : null,
            ])),
            $this->monitorUrl($monitor),
        ));
    }

    public function sslExpiring(Monitor $monitor, int $daysLeft): void
    {
        $title = $daysLeft < 0
            ? "شهادة SSL الخاصة بـ «{$monitor->name}» منتهية"
            : "شهادة SSL الخاصة بـ «{$monitor->name}» تنتهي خلال {$daysLeft} يوم";

        $this->send($monitor, new Alert(
            AlertEvent::SslExpiring,
            $title,
            [
                'الهدف: '.$monitor->target,
                'تاريخ الانتهاء: '.$monitor->ssl_expires_at?->format('Y-m-d'),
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

    protected function monitorUrl(Monitor $monitor): string
    {
        return url("/monitors/{$monitor->id}");
    }
}
