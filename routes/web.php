<?php

use App\Http\Controllers\AgentScriptController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\StatusPageController;
use App\Livewire\Account\Profile;
use App\Livewire\Account\Security;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\TwoFactorChallenge;
use App\Livewire\Auth\Setup;
use App\Livewire\Channels\ChannelForm;
use App\Livewire\Channels\ChannelIndex;
use App\Livewire\Dashboard;
use App\Livewire\Maintenance\MaintenanceForm;
use App\Livewire\Maintenance\MaintenanceIndex;
use App\Livewire\Monitors\MonitorForm;
use App\Livewire\Monitors\MonitorIndex;
use App\Livewire\Monitors\ShowMonitor;
use App\Livewire\Servers\ServerForm;
use App\Livewire\Servers\ServerIndex;
use App\Livewire\Servers\ShowServer;
use App\Livewire\Sites\ShowSite;
use App\Livewire\Sites\SiteForm;
use App\Livewire\Sites\SiteIndex;
use App\Livewire\StatusPages\StatusPageForm;
use App\Livewire\StatusPages\StatusPageIndex;
use Illuminate\Support\Facades\Route;

// Public status pages
Route::get('/status/{statusPage:slug}', [StatusPageController::class, 'show'])->name('status-page.show');
Route::get('/status/{statusPage:slug}/json', [StatusPageController::class, 'json'])->name('status-page.json');

// Agent scripts (no secrets inside; the token is passed at install time)
Route::get('/agent/pingfox-agent.sh', [AgentScriptController::class, 'linux'])->name('agent.linux');
Route::get('/agent/pingfox-agent.ps1', [AgentScriptController::class, 'windows'])->name('agent.windows');

// Language switcher (en | ar)
Route::get('/locale/{locale}', LocaleController::class)->name('locale');

// Auth
Route::get('/login', Login::class)->middleware('guest')->name('login');
Route::get('/setup', Setup::class)->middleware('guest')->name('setup');
Route::get('/two-factor', TwoFactorChallenge::class)->middleware('guest')->name('two-factor');
Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');

// Dashboard
Route::middleware('auth')->group(function () {
    Route::get('/', Dashboard::class)->name('dashboard');

    Route::get('/account/profile', Profile::class)->name('account.profile');
    Route::get('/account/security', Security::class)->name('account.security');

    Route::get('/monitors', MonitorIndex::class)->name('monitors.index');
    Route::get('/monitors/create', MonitorForm::class)->name('monitors.create');
    Route::get('/monitors/{monitor}', ShowMonitor::class)->name('monitors.show');
    Route::get('/monitors/{monitor}/edit', MonitorForm::class)->name('monitors.edit');

    Route::get('/servers', ServerIndex::class)->name('servers.index');
    Route::get('/servers/create', ServerForm::class)->name('servers.create');
    Route::get('/servers/{server}', ShowServer::class)->name('servers.show');
    Route::get('/servers/{server}/edit', ServerForm::class)->name('servers.edit');

    Route::get('/sites', SiteIndex::class)->name('sites.index');
    Route::get('/sites/create', SiteForm::class)->name('sites.create');
    Route::get('/sites/{site}', ShowSite::class)->name('sites.show');
    Route::get('/sites/{site}/edit', SiteForm::class)->name('sites.edit');

    Route::get('/channels', ChannelIndex::class)->name('channels.index');
    Route::get('/channels/create', ChannelForm::class)->name('channels.create');
    Route::get('/channels/{channel}/edit', ChannelForm::class)->name('channels.edit');

    Route::get('/maintenance', MaintenanceIndex::class)->name('maintenance.index');
    Route::get('/maintenance/create', MaintenanceForm::class)->name('maintenance.create');
    Route::get('/maintenance/{window}/edit', MaintenanceForm::class)->name('maintenance.edit');

    Route::get('/status-pages', StatusPageIndex::class)->name('status-pages.index');
    Route::get('/status-pages/create', StatusPageForm::class)->name('status-pages.create');
    Route::get('/status-pages/{statusPage}/edit', StatusPageForm::class)->name('status-pages.edit');
});
