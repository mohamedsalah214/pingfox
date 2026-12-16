<?php

namespace Tests\Feature;

use App\Enums\MonitorStatus;
use App\Livewire\Monitors\MonitorForm;
use App\Models\Monitor;
use App\Models\User;
use App\Monitoring\MonitorRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class PushMonitorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_a_new_cron_job_monitor_waits_one_period_for_its_first_ping(): void
    {
        $this->freezeSecond();
        $monitor = Monitor::factory()->push(300, 60)->create();

        $this->assertSame(32, strlen($monitor->push_token));
        $this->assertTrue($monitor->next_check_at->equalTo(now()->addSeconds(360)));
        $this->assertFalse(Monitor::query()->due()->whereKey($monitor->id)->exists());
        $this->assertStringEndsWith('/api/push/'.$monitor->push_token, $monitor->pushUrl());
    }

    public function test_a_ping_marks_it_up_and_moves_the_deadline(): void
    {
        $this->freezeSecond();
        $monitor = Monitor::factory()->push(300, 60)->create();

        $this->travel(2)->minutes();

        $this->getJson("/api/push/{$monitor->push_token}?msg=Backup+done&ping=1234")
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => 'up']);

        $monitor->refresh();
        $this->assertSame(MonitorStatus::Up, $monitor->status);
        $this->assertSame(1234, $monitor->last_response_time_ms);
        $this->assertSame('Backup done', $monitor->last_message);
        $this->assertTrue($monitor->last_pushed_at->equalTo(now()));
        $this->assertTrue($monitor->next_check_at->equalTo(now()->addSeconds(360)));
        $this->assertSame(1, $monitor->heartbeats()->count());
    }

    public function test_post_works_too(): void
    {
        $monitor = Monitor::factory()->push()->create();

        $this->postJson("/api/push/{$monitor->push_token}")->assertOk();

        $this->assertSame(MonitorStatus::Up, $monitor->fresh()->status);
    }

    public function test_the_job_can_report_a_failure(): void
    {
        $monitor = Monitor::factory()->push()->create();

        $this->getJson("/api/push/{$monitor->push_token}?status=down&msg=Disk+full")->assertOk()->assertJson(['status' => 'down']);

        $monitor->refresh();
        $this->assertSame(MonitorStatus::Down, $monitor->status);
        $this->assertSame('Disk full', $monitor->last_message);
        $this->assertSame(1, $monitor->incidents()->whereNull('resolved_at')->count());
    }

    public function test_a_missed_run_marks_it_down(): void
    {
        $this->freezeSecond();
        $monitor = Monitor::factory()->push(300, 60)->create();
        $this->getJson("/api/push/{$monitor->push_token}")->assertOk();

        $this->travel(5)->minutes();
        $this->assertFalse(Monitor::query()->due()->whereKey($monitor->id)->exists(), 'still inside the grace time');

        $this->travel(2)->minutes();
        $this->assertTrue(Monitor::query()->due()->whereKey($monitor->id)->exists());

        $result = app(MonitorRunner::class)->run($monitor->fresh());

        $this->assertFalse($result->isUp);
        $this->assertStringStartsWith('No ping since', $result->message);
        $this->assertSame(MonitorStatus::Down, $monitor->fresh()->status);

        // The next ping brings it back up and closes the incident.
        $this->getJson("/api/push/{$monitor->push_token}")->assertOk();
        $this->assertSame(MonitorStatus::Up, $monitor->fresh()->status);
        $this->assertSame(0, $monitor->incidents()->whereNull('resolved_at')->count());
    }

    public function test_unknown_and_paused(): void
    {
        $this->getJson('/api/push/'.str_repeat('a', 32))->assertNotFound();

        $monitor = Monitor::factory()->push()->paused()->create();
        $this->getJson("/api/push/{$monitor->push_token}")->assertOk()->assertJson(['paused' => true]);
        $this->assertSame(0, $monitor->heartbeats()->count());
    }

    public function test_resuming_does_not_check_right_away(): void
    {
        $monitor = Monitor::factory()->push()->paused()->create();

        $monitor->update(['is_active' => true]);

        $this->assertTrue($monitor->fresh()->next_check_at->isFuture());
    }

    public function test_creating_one_from_the_form(): void
    {
        $this->actingAs($user = User::factory()->create());

        Livewire::test(MonitorForm::class)
            ->set('type', 'push')
            ->set('name', 'Nightly backup')
            ->set('push_every', 1)
            ->set('push_unit', 'days')
            ->set('grace_minutes', 30)
            ->call('save')
            ->assertHasNoErrors();

        $monitor = Monitor::query()->where('name', 'Nightly backup')->firstOrFail();
        $this->assertSame(86400, $monitor->interval_seconds);
        $this->assertSame(1800, $monitor->grace_seconds);
        $this->assertNull($monitor->host);

        $this->get("/monitors/{$monitor->id}")
            ->assertOk()
            ->assertSee($monitor->pushUrl())
            ->assertSee('pingOnSuccess')
            ->assertDontSee(__('Check now'));

        Livewire::test(MonitorForm::class, ['monitor' => $monitor])
            ->assertSet('push_every', 1)
            ->assertSet('push_unit', 'days')
            ->assertSet('grace_minutes', 30);
    }
}
