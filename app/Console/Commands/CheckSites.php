<?php

namespace App\Console\Commands;

use App\Alerting\Alerter;
use App\Enums\MonitorStatus;
use App\Events\SiteReported;
use App\Models\Site;
use App\Sites\SitePuller;
use Illuminate\Console\Command;

/**
 * Pulls the sites whose metrics URL is due, and marks push-only sites that
 * stopped reporting as down.
 */
class CheckSites extends Command
{
    protected $signature = 'pingfox:sites';

    protected $description = 'Pull site metrics that are due and flag sites that stopped reporting';

    public function handle(SitePuller $puller, Alerter $alerter): int
    {
        $pulled = 0;
        $silent = 0;

        Site::query()
            ->where('is_active', true)
            ->whereNotNull('pull_url')
            ->where(fn ($q) => $q->whereNull('next_pull_at')->orWhere('next_pull_at', '<=', now()))
            ->each(function (Site $site) use ($puller, &$pulled) {
                $puller->pull($site);
                $pulled++;
            });

        Site::query()
            ->where('is_active', true)
            ->whereNull('pull_url')
            ->where('status', MonitorStatus::Up->value)
            ->whereNotNull('last_received_at')
            ->each(function (Site $site) use ($alerter, &$silent) {
                if ($site->last_received_at->gt(now()->subSeconds($site->offline_after_seconds))) {
                    return;
                }

                $site->forceFill(['status' => MonitorStatus::Down, 'status_changed_at' => now()])->save();
                $alerter->siteDown($site, null);
                $silent++;

                if (config('pingfox.realtime')) {
                    rescue(fn () => broadcast(new SiteReported($site)));
                }
            });

        $this->components->info("Pulled {$pulled} site(s); {$silent} went quiet.");

        return self::SUCCESS;
    }
}
