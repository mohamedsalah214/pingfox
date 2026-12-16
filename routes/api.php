<?php

use App\Http\Controllers\AgentReportController;
use App\Http\Controllers\PushController;
use App\Http\Controllers\SiteReportController;
use Illuminate\Support\Facades\Route;

// Pingfox agents report here (token auth, no session or CSRF).
Route::post('/agent/report', AgentReportController::class)
    ->middleware('throttle:agent')
    ->name('agent.report');

// Cron job monitors: the job calls its own URL on every run (GET or POST).
Route::match(['get', 'post'], '/push/{token}', PushController::class)
    ->where('token', '[A-Za-z0-9]{16,40}')
    ->middleware('throttle:push')
    ->name('push');

// Your sites push business numbers and events here (site token auth).
Route::post('/sites/report', SiteReportController::class)
    ->middleware('throttle:sites')
    ->name('sites.report');
