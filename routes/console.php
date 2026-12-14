<?php

use Illuminate\Support\Facades\Schedule;

// Every 10 seconds: queue the monitors whose next check is due.
Schedule::command('pingfox:check')->everyTenSeconds()->withoutOverlapping();

// Every 30 seconds: mark servers whose agent went quiet as down.
Schedule::command('pingfox:servers')->everyThirtySeconds()->withoutOverlapping();

// Every minute: pull site metrics that are due, flag sites that went quiet.
Schedule::command('pingfox:sites')->everyMinute()->withoutOverlapping();

// Once a day: drop heartbeats older than the retention period.
Schedule::command('pingfox:prune')->dailyAt('03:15');
