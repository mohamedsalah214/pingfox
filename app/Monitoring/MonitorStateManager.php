<?php

namespace App\Monitoring;

use App\Alerting\Alerter;
use App\Enums\MonitorStatus;
use App\Models\Incident;
use App\Models\Monitor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turns a single check result into state: a heartbeat row, the monitor's
 * status, incidents, and — only on real transitions — alerts.
 */
class MonitorStateManager
{
    public function __construct(private readonly Alerter $alerter) {}

    public function record(Monitor $monitor, CheckResult $result): void
    {
        $wentDown = false;
        $recoveredIncident = null;
        $recovered = false;

        DB::transaction(function () use ($monitor, $result, &$wentDown, &$recovered, &$recoveredIncident) {
            $now = now();
            $previous = $monitor->status;

            $monitor->heartbeats()->create([
                'is_up' => $result->isUp,
                'response_time_ms' => $result->responseTimeMs,
                'status_code' => $result->statusCode,
                'message' => $result->message ? Str::limit($result->message, 250) : null,
                'checked_at' => $now,
            ]);

            $monitor->last_checked_at = $now;
            $monitor->next_check_at = $now->copy()->addSeconds($monitor->interval_seconds);
            $monitor->last_response_time_ms = $result->responseTimeMs;
            $monitor->last_message = $result->message ? Str::limit($result->message, 250) : null;

            if ($result->isUp) {
                $monitor->consecutive_failures = 0;

                if ($previous !== MonitorStatus::Up) {
                    $monitor->status = MonitorStatus::Up;
                    $monitor->status_changed_at = $now;
                }

                if ($previous === MonitorStatus::Down) {
                    $recovered = true;
                    $recoveredIncident = $monitor->currentIncident();
                    $recoveredIncident?->update(['resolved_at' => $now]);
                }
            } else {
                $monitor->consecutive_failures++;

                // `retries` failures are tolerated; the next one marks the monitor down.
                if ($previous !== MonitorStatus::Down && $monitor->consecutive_failures > $monitor->retries) {
                    $monitor->status = MonitorStatus::Down;
                    $monitor->status_changed_at = $now;

                    Incident::create([
                        'monitor_id' => $monitor->id,
                        'started_at' => $now,
                        'reason' => $monitor->last_message,
                    ]);

                    $wentDown = true;
                }
            }

            $monitor->save();
        });

        if ($wentDown) {
            $this->alerter->monitorDown($monitor, $result);
        }

        if ($recovered) {
            $this->alerter->monitorRecovered($monitor, $recoveredIncident);
        }
    }
}
