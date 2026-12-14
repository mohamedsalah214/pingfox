<?php

use App\Http\Controllers\AgentReportController;
use App\Http\Controllers\SiteReportController;
use Illuminate\Support\Facades\Route;

// Pingfox agents report here (token auth, no session or CSRF).
Route::post('/agent/report', AgentReportController::class)
    ->middleware('throttle:agent')
    ->name('agent.report');

// Your sites push business numbers and events here (site token auth).
Route::post('/sites/report', SiteReportController::class)
    ->middleware('throttle:sites')
    ->name('sites.report');
