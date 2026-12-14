<?php

namespace Tests\Feature;

use App\Enums\MonitorStatus;
use App\Models\Heartbeat;
use App\Models\Monitor;
use App\Models\StatusPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusPageTest extends TestCase
{
    use RefreshDatabase;

    private function pageWithMonitor(array $pageAttributes = []): array
    {
        $monitor = Monitor::factory()->status(MonitorStatus::Up)->create([
            'name' => 'Payment gateway',
            'url' => 'https://secret-internal.example.test',
        ]);

        Heartbeat::create(['monitor_id' => $monitor->id, 'is_up' => true, 'checked_at' => now()]);
        Heartbeat::create(['monitor_id' => $monitor->id, 'is_up' => false, 'checked_at' => now()->subMinute()]);

        $page = StatusPage::factory()->create(['slug' => 'main', ...$pageAttributes]);
        $page->monitors()->attach($monitor);

        return [$page, $monitor];
    }

    public function test_published_page_shows_names_but_not_targets(): void
    {
        $this->pageWithMonitor();

        $this->get('/status/main')
            ->assertOk()
            ->assertSee('Payment gateway')
            ->assertSee('All systems operational')
            ->assertDontSee('secret-internal');
    }

    public function test_json_endpoint(): void
    {
        $this->pageWithMonitor();

        $this->getJson('/status/main/json')
            ->assertOk()
            ->assertJsonPath('overall', 'up')
            ->assertJsonPath('monitors.0.name', 'Payment gateway')
            ->assertJsonPath('monitors.0.uptime', fn ($uptime) => (float) $uptime === 50.0)
            ->assertJsonMissingPath('monitors.0.url');
    }

    public function test_unpublished_page_is_hidden(): void
    {
        $this->pageWithMonitor(['is_published' => false]);

        $this->get('/status/main')->assertNotFound();
    }

    public function test_dashboard_requires_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }
}
