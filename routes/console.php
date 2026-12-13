<?php

use Illuminate\Support\Facades\Schedule;

// Every 10 seconds: queue the monitors whose next check is due.
Schedule::command('raqib:check')->everyTenSeconds()->withoutOverlapping();

// Once a day: drop heartbeats older than the retention period.
Schedule::command('raqib:prune')->dailyAt('03:15');
