<?php

namespace App\Console\Commands;

use App\Models\Heartbeat;
use App\Models\ServerMetric;
use Illuminate\Console\Command;

class PruneHeartbeats extends Command
{
    protected $signature = 'pingfox:prune {--days= : Keep this many days (defaults to config)}';

    protected $description = 'Delete old heartbeats';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: config('pingfox.heartbeat_retention_days', 90));
        $cutoff = now()->subDays($days);
        $deleted = 0;

        // Delete in chunks to keep SQLite/MySQL locks short.
        do {
            $ids = Heartbeat::query()->where('checked_at', '<', $cutoff)->limit(5000)->pluck('id');
            $deleted += $ids->isEmpty() ? 0 : Heartbeat::query()->whereIn('id', $ids)->delete();
        } while ($ids->isNotEmpty());

        $this->components->info("Deleted {$deleted} heartbeat(s) older than {$days} days.");

        $metricDays = (int) config('pingfox.servers.metrics_retention_days', 7);
        $metrics = 0;

        do {
            $ids = ServerMetric::query()->where('recorded_at', '<', now()->subDays($metricDays))->limit(5000)->pluck('id');
            $metrics += $ids->isEmpty() ? 0 : ServerMetric::query()->whereIn('id', $ids)->delete();
        } while ($ids->isNotEmpty());

        $this->components->info("Deleted {$metrics} server metric(s) older than {$metricDays} days.");

        return self::SUCCESS;
    }
}
