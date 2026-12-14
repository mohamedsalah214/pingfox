<?php

namespace Tests\Feature;

use App\Enums\AlertEvent;
use App\Enums\MonitorStatus;
use App\Jobs\SendAlert;
use App\Models\NotificationChannel;
use App\Models\Server;
use App\Models\ServerMetric;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ServerAgentTest extends TestCase
{
    use RefreshDatabase;

    private Server $server;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        NotificationChannel::factory()->create();

        $this->server = Server::factory()->create();
        $this->token = $this->server->issueToken();
        $this->server->save();
    }

    private function report(array $overrides = [], ?string $token = null)
    {
        return $this->withToken($token ?? $this->token)->postJson('/api/agent/report', array_replace_recursive([
            'hostname' => 'web-1',
            'os' => 'Ubuntu 24.04 LTS',
            'agent' => 'pingfox-agent/1.0 linux',
            'uptime' => 3600,
            'cpu' => ['percent' => 12.5, 'cores' => 4, 'model' => 'Xeon', 'load' => [0.5, 0.4, 0.3]],
            'memory' => ['total' => 8_000_000_000, 'used' => 2_000_000_000, 'swap_total' => 0, 'swap_used' => 0],
            'disks' => [
                ['mount' => '/', 'total' => 100_000_000_000, 'used' => 40_000_000_000],
                ['mount' => '/data', 'total' => 100_000_000_000, 'used' => 70_000_000_000],
            ],
            'network' => ['rx_bytes' => 1_000_000, 'tx_bytes' => 500_000],
            'processes' => [['name' => 'php-fpm', 'cpu' => 8.2, 'mem' => 3.1]],
        ], $overrides));
    }

    public function test_a_report_updates_the_server_and_stores_a_metric(): void
    {
        $this->report()->assertOk()->assertJson(['ok' => true]);

        $server = $this->server->fresh();
        $this->assertSame(MonitorStatus::Up, $server->status);
        $this->assertSame('web-1', $server->hostname);
        $this->assertSame(12.5, $server->cpu_percent);
        $this->assertSame(25.0, $server->ram_percent);
        $this->assertSame(70.0, $server->disk_percent); // the fullest disk
        $this->assertCount(2, $server->disks);
        $this->assertDatabaseCount('server_metrics', 1);
    }

    public function test_network_rates_come_from_counter_deltas(): void
    {
        $this->freezeSecond();
        $this->report();
        $this->travel(30)->seconds();
        $this->report(['network' => ['rx_bytes' => 4_000_000, 'tx_bytes' => 800_000]]);

        $server = $this->server->fresh();
        $this->assertSame(100_000, $server->net_rx_bps);
        $this->assertSame(10_000, $server->net_tx_bps);
    }

    public function test_a_bad_token_is_rejected(): void
    {
        $this->report([], 'pfx_wrong')->assertUnauthorized();
        $this->postJson('/api/agent/report', [])->assertUnauthorized();
    }

    public function test_invalid_payloads_get_422(): void
    {
        $this->report(['cpu' => ['percent' => 'lots']])->assertStatus(422);
    }

    public function test_sustained_high_cpu_alerts_once_and_recovers(): void
    {
        foreach (range(1, 4) as $i) {
            $this->report(['cpu' => ['percent' => 97]]);
            $this->travel(30)->seconds();
        }

        Queue::assertPushed(SendAlert::class, 1);
        Queue::assertPushed(SendAlert::class, fn (SendAlert $job) => $job->alert->event === AlertEvent::Warning
            && str_contains($job->alert->title, 'High CPU'));
        $this->assertTrue($this->server->fresh()->cpu_alerting);

        $this->travel(10)->minutes();
        foreach (range(1, 4) as $i) {
            $this->report(['cpu' => ['percent' => 10]]);
            $this->travel(30)->seconds();
        }

        $this->assertFalse($this->server->fresh()->cpu_alerting);
        Queue::assertPushed(SendAlert::class, fn (SendAlert $job) => $job->alert->event === AlertEvent::Recovered);
    }

    public function test_a_full_disk_alerts_right_away(): void
    {
        $this->report(['disks' => [['mount' => 'C:', 'total' => 100, 'used' => 94]]]);

        Queue::assertPushed(SendAlert::class, fn (SendAlert $job) => str_contains($job->alert->title, 'Disk almost full'));
    }

    public function test_silent_servers_go_down_and_come_back(): void
    {
        $this->report();
        $this->travel(5)->minutes();

        $this->artisan('pingfox:servers')->assertSuccessful();
        $this->assertSame(MonitorStatus::Down, $this->server->fresh()->status);
        Queue::assertPushed(SendAlert::class, fn (SendAlert $job) => $job->alert->event === AlertEvent::Down);

        $this->report();
        $this->assertSame(MonitorStatus::Up, $this->server->fresh()->status);
        Queue::assertPushed(SendAlert::class, fn (SendAlert $job) => $job->alert->event === AlertEvent::Recovered);
    }

    public function test_paused_servers_ignore_reports(): void
    {
        $this->server->update(['is_active' => false]);

        $this->report()->assertOk()->assertJson(['paused' => true]);
        $this->assertSame(0, ServerMetric::count());
    }

    public function test_agent_scripts_are_served(): void
    {
        $this->get('/agent/pingfox-agent.sh')->assertOk()->assertSee('pingfox-agent', false);
        $this->get('/agent/pingfox-agent.ps1')->assertOk()->assertSee('Install-PingfoxAgent', false);
    }

    public function test_server_pages_render(): void
    {
        $this->actingAs(User::factory()->create());
        $this->report();

        $this->get('/servers')->assertOk()->assertSee($this->server->name);
        $this->get("/servers/{$this->server->id}")->assertOk()->assertSee('Ubuntu 24.04 LTS')->assertSee('php-fpm');
        $this->get('/servers/create')->assertOk();
    }
}
