<?php

namespace App\Jobs;

use App\Models\Monitor;
use App\Monitoring\MonitorRunner;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckMonitor implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 90;

    /** Never run two checks of the same monitor at once. */
    public int $uniqueFor = 120;

    public function __construct(public int $monitorId) {}

    public function uniqueId(): string
    {
        return (string) $this->monitorId;
    }

    public function handle(MonitorRunner $runner): void
    {
        $monitor = Monitor::find($this->monitorId);

        // Deleted or paused since it was queued.
        if (! $monitor || ! $monitor->is_active) {
            return;
        }

        $runner->run($monitor);
    }
}
