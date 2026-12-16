<?php

namespace Tests\Feature;

use App\Enums\MonitorStatus;
use App\Livewire\Maintenance\MaintenanceForm;
use App\Livewire\Maintenance\MaintenanceIndex;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use App\Models\StatusPage;
use App\Models\User;
use App\Monitoring\MonitorRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Http::fake(['*' => Http::response('boom', 503)]);
    }

    public function test_covered_monitors_are_not_checked_while_it_runs(): void
    {
        $monitor = Monitor::factory()->status(MonitorStatus::Up)->create();
        $other = Monitor::factory()->status(MonitorStatus::Up)->create();
        MaintenanceWindow::factory()->create()->monitors()->attach($monitor);

        $this->assertTrue($monitor->inMaintenance());
        $this->assertFalse($other->inMaintenance());

        app(MonitorRunner::class)->run($monitor);

        $this->assertSame(MonitorStatus::Up, $monitor->fresh()->status);
        $this->assertSame(0, $monitor->heartbeats()->count());
        $this->assertTrue($monitor->fresh()->next_check_at->isFuture());
        Http::assertNothingSent();

        // An uncovered monitor is checked as usual.
        app(MonitorRunner::class)->run($other);
        $this->assertSame(MonitorStatus::Down, $other->fresh()->status);
    }

    public function test_all_monitors_and_after_the_end(): void
    {
        $monitor = Monitor::factory()->status(MonitorStatus::Up)->create();
        $window = MaintenanceWindow::factory()->everything()->create();

        $this->assertTrue($monitor->inMaintenance());
        $this->assertTrue($monitor->inMaintenance(MaintenanceWindow::coverage()));

        $window->update(['ends_at' => now()->subSecond()]);

        $this->assertFalse($monitor->inMaintenance());
        app(MonitorRunner::class)->run($monitor);
        $this->assertSame(MonitorStatus::Down, $monitor->fresh()->status);
    }

    public function test_cron_jobs_during_and_after_maintenance(): void
    {
        $monitor = Monitor::factory()->push(300, 60)->status(MonitorStatus::Up)->create();
        $window = MaintenanceWindow::factory()->everything()->create();

        // A failure reported during maintenance is ignored.
        $this->getJson("/api/push/{$monitor->push_token}?status=down")->assertOk()->assertJson(['maintenance' => true]);
        $this->assertSame(MonitorStatus::Up, $monitor->fresh()->status);
        $this->assertSame(0, $monitor->heartbeats()->count());

        // Long after the last ping, but the window just ended: the job gets a full period again.
        $monitor->forceFill(['last_pushed_at' => now()->subHours(3)])->saveQuietly();
        $window->update(['ends_at' => now()->subMinutes(2)]);

        app(MonitorRunner::class)->run($monitor->fresh());

        $this->assertSame(MonitorStatus::Up, $monitor->fresh()->status);
        $this->assertTrue($monitor->fresh()->next_check_at->gt(now()->addMinutes(3)));
    }

    public function test_planning_and_ending_from_the_pages(): void
    {
        $this->actingAs(User::factory()->create());
        $monitor = Monitor::factory()->create(['name' => 'Main website']);

        Livewire::test(MaintenanceForm::class)
            ->set('title', 'Deploy v2')
            ->call('startNow', 60)
            ->call('save')
            ->assertHasErrors('monitors')
            ->set('monitors', [(string) $monitor->id])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('maintenance.index'));

        $window = MaintenanceWindow::query()->where('title', 'Deploy v2')->firstOrFail();
        $this->assertTrue($window->isActive());
        $this->assertTrue($monitor->inMaintenance());

        $this->get('/maintenance')->assertOk()->assertSee('Deploy v2')->assertSee('Main website');
        $this->get('/monitors')->assertSee('In maintenance');
        $this->get("/monitors/{$monitor->id}")->assertSee('In maintenance: Deploy v2');
        $this->get('/')->assertSee('Maintenance in progress: Deploy v2');

        Livewire::test(MaintenanceIndex::class)->call('endNow', $window->id);
        $this->assertFalse($monitor->fresh()->inMaintenance());
    }

    public function test_the_end_must_be_after_the_start(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(MaintenanceForm::class)
            ->set('title', 'Backwards')
            ->set('all_monitors', true)
            ->set('starts_at', now()->addHour()->format(MaintenanceForm::INPUT_FORMAT))
            ->set('ends_at', now()->format(MaintenanceForm::INPUT_FORMAT))
            ->call('save')
            ->assertHasErrors('ends_at');
    }

    public function test_a_down_monitor_in_maintenance_is_not_an_alarm(): void
    {
        $this->actingAs(User::factory()->create());
        $monitor = Monitor::factory()->status(MonitorStatus::Down)->create(['name' => 'Payments API']);
        MaintenanceWindow::factory()->create()->monitors()->attach($monitor);

        $this->get('/')->assertOk()->assertDontSee('Payments API is down');
    }

    public function test_status_pages_announce_it(): void
    {
        $monitor = Monitor::factory()->status(MonitorStatus::Down)->create(['name' => 'Payment gateway']);
        $page = StatusPage::factory()->create(['slug' => 'main']);
        $page->monitors()->attach($monitor);

        MaintenanceWindow::factory()->create(['title' => 'Database upgrade', 'description' => 'Back in an hour.'])->monitors()->attach($monitor);
        MaintenanceWindow::factory()->upcoming()->everything()->create(['title' => 'Network change']);

        $this->get('/status/main')
            ->assertOk()
            ->assertSee('Maintenance in progress: Database upgrade')
            ->assertSee('Back in an hour.')
            ->assertSee('Planned maintenance: Network change')
            ->assertSee('Scheduled maintenance in progress')
            ->assertDontSee('Major outage');
    }
}
