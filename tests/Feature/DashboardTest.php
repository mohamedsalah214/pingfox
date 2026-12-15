<?php

namespace Tests\Feature;

use App\Enums\MonitorStatus;
use App\Http\Middleware\SetLocale;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\Server;
use App\Models\User;
use App\Sites\SiteReportRecorder;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->actingAs(User::factory()->create());
    }

    public function test_first_run_shows_the_three_ways_to_start(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Watch a website or API')
            ->assertSee('Watch a server')
            ->assertSee('Follow a site');
    }

    public function test_it_sums_up_monitors_servers_and_sites(): void
    {
        Monitor::factory()->status(MonitorStatus::Up)->create(['name' => 'Main website']);
        $api = Monitor::factory()->status(MonitorStatus::Down)->create(['name' => 'Payments API', 'last_message' => 'Connection timed out']);
        Incident::create(['monitor_id' => $api->id, 'started_at' => now()->subMinutes(5), 'reason' => 'Connection timed out']);

        Server::factory()->create(['name' => 'web-1', 'status' => MonitorStatus::Up, 'cpu_percent' => 12.5, 'ram_percent' => 40, 'disk_percent' => 91, 'disk_alerting' => true]);
        Server::factory()->create(['name' => 'db-1', 'status' => MonitorStatus::Down, 'last_seen_at' => now()->subHour()]);

        $site = Site::factory()->create(['name' => 'Online store']);
        app(SiteReportRecorder::class)->record($site, [
            'metrics' => ['orders' => ['today' => 14]],
            'events' => [['level' => 'error', 'title' => 'Payment failed']],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Payments API is down')
            ->assertSee('db-1 stopped reporting')
            ->assertSee('Disk on web-1 is high')
            ->assertSee('Payments API went down')
            ->assertSee('Online store: Payment failed')
            ->assertSee('Orders today')
            ->assertSee('Main website');
    }

    public function test_all_good_when_nothing_is_wrong(): void
    {
        Monitor::factory()->status(MonitorStatus::Up)->create();

        $this->get('/')->assertOk()->assertSee('All systems operational');
    }

    public function test_it_renders_in_arabic(): void
    {
        Monitor::factory()->status(MonitorStatus::Down)->create(['name' => 'Shop']);

        $this->withCookie(SetLocale::COOKIE, 'ar')
            ->get('/')
            ->assertOk()
            ->assertSee(__('Needs attention', [], 'ar'))
            ->assertSee(__('Recent activity', [], 'ar'));
    }

    public function test_the_monitors_list_has_its_own_page(): void
    {
        Monitor::factory()->create(['name' => 'Main website']);

        $this->get('/monitors')->assertOk()->assertSee('Main website')->assertSee(__('New monitor'));
    }

    public function test_the_logo_and_sidebar_link_to_the_dashboard(): void
    {
        $html = $this->get('/monitors')->assertOk()->getContent();

        $this->assertStringContainsString('href="'.route('dashboard').'" class="group flex', $html);
        $this->assertStringContainsString('bi-speedometer2', $html);
    }
}
