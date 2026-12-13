<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\StatusPageController;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Setup;
use App\Livewire\Channels\ChannelForm;
use App\Livewire\Channels\ChannelIndex;
use App\Livewire\Dashboard;
use App\Livewire\Monitors\MonitorForm;
use App\Livewire\Monitors\ShowMonitor;
use App\Livewire\StatusPages\StatusPageForm;
use App\Livewire\StatusPages\StatusPageIndex;
use Illuminate\Support\Facades\Route;

// Public status pages
Route::get('/status/{statusPage:slug}', [StatusPageController::class, 'show'])->name('status-page.show');
Route::get('/status/{statusPage:slug}/json', [StatusPageController::class, 'json'])->name('status-page.json');

// Language switcher (en | ar)
Route::get('/locale/{locale}', LocaleController::class)->name('locale');

// Auth
Route::get('/login', Login::class)->middleware('guest')->name('login');
Route::get('/setup', Setup::class)->middleware('guest')->name('setup');
Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');

// Dashboard
Route::middleware('auth')->group(function () {
    Route::get('/', Dashboard::class)->name('dashboard');

    Route::get('/monitors/create', MonitorForm::class)->name('monitors.create');
    Route::get('/monitors/{monitor}', ShowMonitor::class)->name('monitors.show');
    Route::get('/monitors/{monitor}/edit', MonitorForm::class)->name('monitors.edit');

    Route::get('/channels', ChannelIndex::class)->name('channels.index');
    Route::get('/channels/create', ChannelForm::class)->name('channels.create');
    Route::get('/channels/{channel}/edit', ChannelForm::class)->name('channels.edit');

    Route::get('/status-pages', StatusPageIndex::class)->name('status-pages.index');
    Route::get('/status-pages/create', StatusPageForm::class)->name('status-pages.create');
    Route::get('/status-pages/{statusPage}/edit', StatusPageForm::class)->name('status-pages.edit');
});
