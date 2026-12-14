<?php

namespace App\Console\Commands;

use App\Alerting\Alerter;
use App\Enums\MonitorStatus;
use App\Events\ServerReported;
use App\Models\Server;
use Illuminate\Console\Command;

/**
 * Marks servers whose agent went quiet as down, and alerts once.
 */
class CheckServers extends Command
{
    protected $signature = 'pingfox:servers';

    protected $description = 'Mark servers that stopped reporting as down';

    public function handle(Alerter $alerter): int
    {
        $count = 0;

        Server::query()
            ->where('is_active', true)
            ->where('status', MonitorStatus::Up->value)
            ->whereNotNull('last_seen_at')
            ->each(function (Server $server) use ($alerter, &$count) {
                if ($server->last_seen_at->gt(now()->subSeconds($server->offline_after_seconds))) {
                    return;
                }

                $server->forceFill(['status' => MonitorStatus::Down, 'status_changed_at' => now()])->save();
                $alerter->serverOffline($server);
                $count++;

                if (config('pingfox.realtime')) {
                    rescue(fn () => broadcast(new ServerReported($server)));
                }
            });

        $this->components->info("{$count} server(s) went offline.");

        return self::SUCCESS;
    }
}
