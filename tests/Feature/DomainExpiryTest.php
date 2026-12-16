<?php

namespace Tests\Feature;

use App\Enums\AlertEvent;
use App\Jobs\SendAlert;
use App\Models\Monitor;
use App\Models\NotificationChannel;
use App\Monitoring\DomainExpiryReader;
use App\Monitoring\MonitorRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DomainExpiryTest extends TestCase
{
    use RefreshDatabase;

    private static function rdap(string $date): array
    {
        return ['objectClassName' => 'domain', 'events' => [
            ['eventAction' => 'registration', 'eventDate' => '2015-01-01T00:00:00Z'],
            ['eventAction' => 'expiration', 'eventDate' => $date],
        ]];
    }

    public function test_the_reader_walks_up_to_the_registered_domain(): void
    {
        Http::fake([
            'rdap.org/domain/shop.example.co.uk' => Http::response(['errorCode' => 404], 404),
            'rdap.org/domain/example.co.uk' => Http::response(self::rdap('2027-05-01T00:00:00Z')),
        ]);

        $found = app(DomainExpiryReader::class)->lookup('www.shop.example.co.uk');

        $this->assertSame('example.co.uk', $found['domain']);
        $this->assertSame('2027-05-01', $found['expires_at']->format('Y-m-d'));
        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/co.uk') || str_contains($request->url(), 'www.'));
    }

    public function test_the_reader_gives_up_quietly(): void
    {
        Http::fake(['rdap.org/*' => Http::response('', 500)]);

        $reader = app(DomainExpiryReader::class);

        $this->assertNull($reader->lookup('example.eg'));
        $this->assertNull($reader->lookup('192.168.1.10'));
        $this->assertNull($reader->lookup('localhost'));
        Http::assertSentCount(1);
    }

    public function test_only_public_domains_are_watched(): void
    {
        $this->assertSame('shop-example.com', Monitor::factory()->make(['url' => 'https://shop-example.com/login'])->domainHost());
        $this->assertNull(Monitor::factory()->make(['url' => 'http://pingfox.test'])->domainHost());
        $this->assertNull(Monitor::factory()->ping('10.0.0.5')->make()->domainHost());
        $this->assertNull(Monitor::factory()->push()->make()->domainHost());
    }

    public function test_a_check_reads_the_expiry_once_a_day_and_alerts(): void
    {
        config(['pingfox.domain_checks' => true]);
        Queue::fake();
        NotificationChannel::factory()->create();

        Http::fake([
            'rdap.org/*' => Http::response(self::rdap(now()->addDays(10)->toIso8601String())),
            'shop-example.com/*' => Http::response('ok'),
        ]);

        $monitor = Monitor::factory()->create(['url' => 'http://shop-example.com/', 'domain_alert_days' => 30]);
        $runner = app(MonitorRunner::class);

        $runner->run($monitor);

        $monitor->refresh();
        $this->assertSame('shop-example.com', $monitor->domain_name);
        $this->assertContains($monitor->domainDaysLeft(), [9, 10]);
        Queue::assertPushed(SendAlert::class, fn (SendAlert $job) => $job->alert->event === AlertEvent::DomainExpiring);

        // Same day: no second lookup and no second alert.
        $runner->run($monitor->fresh());
        Http::assertSentCount(3); // two checks, one RDAP lookup
        Queue::assertPushed(SendAlert::class, 1);

        $this->actingAs(\App\Models\User::factory()->create())
            ->get("/monitors/{$monitor->id}")
            ->assertOk()
            ->assertSee('shop-example.com · '.$monitor->domain_expires_at->format('Y-m-d'));

        $this->get('/')->assertSee('Domain shop-example.com expires soon');
    }

    public function test_zero_turns_it_off(): void
    {
        config(['pingfox.domain_checks' => true]);
        Http::fake(['*' => Http::response('ok')]);

        $monitor = Monitor::factory()->create(['url' => 'http://shop-example.com/', 'domain_alert_days' => 0]);
        app(MonitorRunner::class)->run($monitor);

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'rdap.org'));
        $this->assertNull($monitor->fresh()->domain_checked_at);
    }
}
