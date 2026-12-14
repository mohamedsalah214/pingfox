<?php

use App\Http\Controllers\AgentReportController;
use Illuminate\Support\Facades\Route;

// Pingfox agents report here (token auth, no session or CSRF).
Route::post('/agent/report', AgentReportController::class)
    ->middleware('throttle:agent')
    ->name('agent.report');
