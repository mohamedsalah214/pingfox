<?php

namespace Tests\Feature;

use App\Jobs\CheckMonitor;
use App\Models\Heartbeat;
use App\Models\Monitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CheckMonitorsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_due_active_monitors_are_queued(): void
    {
        Queue::fake();

        $due = Monitor::factory()->create();
        $overdue = Monitor::factory()->create(['next_check_at' => now()->subMinute()]);
        Monitor::factory()->create(['next_check_at' => now()->addMinutes(5)]);
        Monitor::factory()->paused()->create();

        $this->artisan('pingfox:check')->assertSuccessful();

        Queue::assertPushed(CheckMonitor::class, 2);
        Queue::assertPushed(CheckMonitor::class, fn (CheckMonitor $job) => $job->monitorId === $due->id);
        Queue::assertPushed(CheckMonitor::class, fn (CheckMonitor $job) => $job->monitorId === $overdue->id);
        $this->assertTrue($due->fresh()->next_check_at->isFuture());
    }

    public function test_running_twice_does_not_queue_twice(): void
    {
        Queue::fake();
        Monitor::factory()->create();

        $this->artisan('pingfox:check');
        $this->artisan('pingfox:check');

        Queue::assertPushed(CheckMonitor::class, 1);
    }

    public function test_prune_removes_old_heartbeats(): void
    {
        $monitor = Monitor::factory()->create();
        Heartbeat::create(['monitor_id' => $monitor->id, 'is_up' => true, 'checked_at' => now()->subDays(100)]);
        Heartbeat::create(['monitor_id' => $monitor->id, 'is_up' => true, 'checked_at' => now()->subDay()]);

        $this->artisan('pingfox:prune', ['--days' => 90])->assertSuccessful();

        $this->assertDatabaseCount('heartbeats', 1);
    }
}
