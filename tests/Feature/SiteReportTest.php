<?php

namespace Tests\Feature;

use App\Enums\AlertEvent;
use App\Enums\MonitorStatus;
use App\Jobs\SendAlert;
use App\Models\NotificationChannel;
use App\Models\Site;
use App\Models\SiteMetricPoint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SiteReportTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        NotificationChannel::factory()->create();

        $this->site = Site::factory()->create();
        $this->token = $this->site->issueToken();
        $this->site->save();
    }

    private function push(array $body, ?string $token = null)
    {
        return $this->withToken($token ?? $this->token)->postJson('/api/sites/report', $body);
    }

    public function test_any_numbers_become_metrics(): void
    {
        $this->push(['metrics' => [
            'users' => ['total' => 1520, 'today' => 12],
            'orders' => ['today' => 34, 'revenue' => '18250.5'],
            'note' => 'ignored',
        ]])->assertOk()->assertJson(['ok' => true, 'metrics' => 4, 'events' => 0]);

        $site = $this->site->fresh();
        $this->assertSame(MonitorStatus::Up, $site->status);
        $this->assertNotNull($site->last_received_at);

        $metrics = $site->metrics()->get()->keyBy('key');
        $this->assertSame(['users.total', 'users.today', 'orders.today', 'orders.revenue'], $metrics->keys()->all());
        $this->assertSame(18250.5, $metrics['orders.revenue']->last_value);
        $this->assertSame('Orders revenue', $metrics['orders.revenue']->name());
        $this->assertSame(4, SiteMetricPoint::count());
    }

    public function test_numbers_at_the_top_level_work_too(): void
    {
        $this->push(['signups' => 5, 'events' => []])->assertOk()->assertJson(['metrics' => 1]);

        $this->assertSame(5.0, $this->site->metrics()->first()->last_value);
    }

    public function test_reports_within_a_minute_update_the_same_point(): void
    {
        $this->push(['metrics' => ['orders' => 1]]);
        $this->push(['metrics' => ['orders' => 2]]);

        $metric = $this->site->metrics()->first();
        $this->assertSame(2.0, $metric->last_value);
        $this->assertSame(1.0, $metric->previous_value);
        $this->assertSame(1, $metric->points()->count());
        $this->assertSame(2.0, $metric->points()->first()->value);

        $this->travel(2)->minutes();
        $this->push(['metrics' => ['orders' => 3]]);
        $this->assertSame(2, $metric->points()->count());
    }

    public function test_events_are_stored_and_errors_alert(): void
    {
        $this->push(['events' => [
            ['level' => 'error', 'title' => 'Payment failed', 'body' => 'Order #12: card declined'],
            ['level' => 'info', 'title' => 'Deployed v2.3'],
            'Cache cleared',
            ['level' => 'weird', 'title' => 'Unknown level'],
            ['body' => 'no title'],
        ]])->assertOk()->assertJson(['events' => 4]);

        $events = $this->site->events()->get();
        $this->assertCount(4, $events);
        $this->assertSame(['error', 'info', 'info', 'info'], $events->sortBy('id')->pluck('level')->values()->all());
        $this->assertSame('Cache cleared', $events->sortBy('id')->values()[2]->title);

        Queue::assertPushed(SendAlert::class, 1);
        Queue::assertPushed(SendAlert::class, fn (SendAlert $job) => $job->alert->event === AlertEvent::Down
            && str_contains($job->alert->title, 'Payment failed'));
    }

    public function test_rules_alert_once_and_recover(): void
    {
        $this->site->rules()->create(['metric_key' => 'orders.today', 'operator' => '<', 'threshold' => 1]);

        $this->push(['metrics' => ['orders' => ['today' => 0]]]);
        $this->push(['metrics' => ['orders' => ['today' => 0]]]);
        Queue::assertPushed(SendAlert::class, 1);
        $this->assertTrue($this->site->rules()->first()->is_alerting);

        $this->push(['metrics' => ['orders' => ['today' => 3]]]);
        Queue::assertPushed(SendAlert::class, 2);
        Queue::assertPushed(SendAlert::class, fn (SendAlert $job) => $job->alert->event === AlertEvent::Recovered);
        $this->assertFalse($this->site->rules()->first()->is_alerting);
    }

    public function test_bad_tokens_and_bad_bodies_are_refused(): void
    {
        $this->push(['metrics' => ['a' => 1]], 'pfs_wrong')->assertUnauthorized();
        $this->push([1, 2, 3])->assertStatus(422);
        $this->withToken($this->token)->postJson('/api/sites/report', [])->assertStatus(422);
    }

    public function test_paused_sites_ignore_reports(): void
    {
        $this->site->update(['is_active' => false]);

        $this->push(['metrics' => ['a' => 1]])->assertOk()->assertJson(['paused' => true]);
        $this->assertSame(0, $this->site->metrics()->count());
    }

    public function test_push_sites_that_go_quiet_are_marked_down_then_recover(): void
    {
        $this->push(['metrics' => ['a' => 1]]);

        $this->travel($this->site->offline_after_seconds + 60)->seconds();
        $this->artisan('pingfox:sites')->assertSuccessful();

        $this->assertSame(MonitorStatus::Down, $this->site->fresh()->status);
        Queue::assertPushed(SendAlert::class, fn (SendAlert $job) => $job->alert->event === AlertEvent::Down);

        $this->push(['metrics' => ['a' => 2]]);
        $this->assertSame(MonitorStatus::Up, $this->site->fresh()->status);
        Queue::assertPushed(SendAlert::class, fn (SendAlert $job) => $job->alert->event === AlertEvent::Recovered);
    }

    public function test_a_websocket_server_that_is_down_does_not_break_reports(): void
    {
        Broadcast::extend('boom', fn () => new class extends Broadcaster
        {
            public function auth($request) {}

            public function validAuthenticationResponse($request, $result) {}

            public function broadcast(array $channels, $event, array $payload = [])
            {
                throw new BroadcastException('Reverb is down');
            }
        });

        config([
            'pingfox.realtime' => true,
            'broadcasting.default' => 'boom',
            'broadcasting.connections.boom' => ['driver' => 'boom'],
        ]);

        $this->push(['metrics' => ['a' => 1]])->assertOk();
        $this->assertSame(1.0, $this->site->metrics()->first()->last_value);
    }
}
