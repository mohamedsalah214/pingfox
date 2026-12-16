<?php

namespace App\Monitoring\Checkers;

use App\Models\Monitor;
use App\Monitoring\CheckResult;
use Carbon\CarbonInterval;

/**
 * Cron job (push) monitors are never called by Pingfox. The scheduler only
 * reaches this checker when the deadline passed without a ping, so a run of
 * the job was missed.
 */
class PushChecker implements Checker
{
    public function check(Monitor $monitor): CheckResult
    {
        if ($monitor->last_pushed_at && $monitor->pushDeadline($monitor->last_pushed_at)->isFuture()) {
            return CheckResult::up(message: 'Ping received '.$monitor->last_pushed_at->locale('en')->diffForHumans());
        }

        $every = CarbonInterval::seconds($monitor->interval_seconds)->cascade()->locale('en')->forHumans();

        return CheckResult::down($monitor->last_pushed_at
            ? 'No ping since '.$monitor->last_pushed_at->locale('en')->diffForHumans().", expected every {$every}"
            : "No ping received yet, expected every {$every}");
    }
}
