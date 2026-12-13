<?php

namespace Tests\Feature;

use App\Enums\AlertEvent;
use App\Enums\MonitorStatus;
use App\Jobs\SendAlert;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\NotificationChannel;
use App\Monitoring\CheckResult;
use App\Monitoring\MonitorStateManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MonitorStateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        NotificationChannel::factory()->create();
    }

    private function record(Monitor $monitor, CheckResult $result): void
    {
        app(MonitorStateManager::class)->record($monitor, $result);
    }

    public function test_first_successful_check_marks_monitor_up_without_alerting(): void
    {
        $monitor = Monitor::factory()->create();

        $this->record($monitor, CheckResult::up(120, 200, 'OK'));

        $monitor->refresh();
        $this->assertSame(MonitorStatus::Up, $monitor->status);
        $this->assertSame(120, $monitor->last_response_time_ms);
        $this->assertNotNull($monitor->next_check_at);
        $this->assertDatabaseCount('heartbeats', 1);
        Queue::assertNothingPushed();
    }

    public function test_retries_are_tolerated_before_going_down(): void
    {
        $monitor = Monitor::factory()->status(MonitorStatus::Up)->create(['retries' => 1]);

        $this->record($monitor, CheckResult::down('timeout'));
        $this->assertSame(MonitorStatus::Up, $monitor->fresh()->status);
        Queue::assertNothingPushed();

        $this->record($monitor, CheckResult::down('timeout'));
        $this->assertSame(MonitorStatus::Down, $monitor->fresh()->status);
        $this->assertDatabaseCount('incidents', 1);
        Queue::assertPushed(SendAlert::class, fn (SendAlert $job) => $job->alert->event === AlertEvent::Down);
    }

    public function test_staying_down_does_not_repeat_the_alert(): void
    {
        $monitor = Monitor::factory()->create();

        $this->record($monitor, CheckResult::down('refused'));
        $this->record($monitor, CheckResult::down('refused'));
        $this->record($monitor, CheckResult::down('refused'));

        Queue::assertPushed(SendAlert::class, 1);
        $this->assertDatabaseCount('incidents', 1);
        $this->assertSame(3, $monitor->fresh()->consecutive_failures);
    }

    public function test_recovery_resolves_the_incident_and_alerts(): void
    {
        $monitor = Monitor::factory()->create();

        $this->record($monitor, CheckResult::down('refused'));
        $this->record($monitor, CheckResult::up(80, 200));

        $this->assertSame(MonitorStatus::Up, $monitor->fresh()->status);
        $this->assertNotNull(Incident::first()->resolved_at);
        Queue::assertPushed(SendAlert::class, fn (SendAlert $job) => $job->alert->event === AlertEvent::Recovered);
    }

    public function test_alerts_use_the_monitor_channels_before_defaults(): void
    {
        $own = NotificationChannel::factory()->telegram()->create(['is_default' => false]);
        $monitor = Monitor::factory()->create();
        $monitor->notificationChannels()->attach($own);

        $this->record($monitor, CheckResult::down('refused'));

        Queue::assertPushed(SendAlert::class, 1);
        Queue::assertPushed(SendAlert::class, fn (SendAlert $job) => $job->channel->is($own));
    }

    public function test_pausing_and_resuming(): void
    {
        $monitor = Monitor::factory()->status(MonitorStatus::Down)->create(['consecutive_failures' => 4]);

        $monitor->update(['is_active' => false]);
        $this->assertSame(MonitorStatus::Paused, $monitor->fresh()->status);

        $monitor->update(['is_active' => true]);
        $monitor->refresh();
        $this->assertSame(MonitorStatus::Pending, $monitor->status);
        $this->assertSame(0, $monitor->consecutive_failures);
        $this->assertNull($monitor->next_check_at);
    }
}
