<?php

namespace App\Console\Commands;

use App\Jobs\CheckMonitor;
use App\Models\Monitor;
use Illuminate\Console\Command;

class CheckMonitors extends Command
{
    protected $signature = 'pingfox:check';

    protected $description = 'Queue a check for every monitor that is due';

    public function handle(): int
    {
        $count = 0;

        Monitor::query()->due()->lazyById(100)->each(function (Monitor $monitor) use (&$count) {
            // Reserve the slot first so the next tick does not queue it again.
            $monitor->forceFill(['next_check_at' => now()->addSeconds($monitor->interval_seconds)])->saveQuietly();

            CheckMonitor::dispatch($monitor->id);
            $count++;
        });

        $this->components->info("Queued {$count} check(s).");

        return self::SUCCESS;
    }
}
