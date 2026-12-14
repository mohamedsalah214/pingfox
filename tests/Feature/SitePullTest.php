<?php

namespace Tests\Feature;

use App\Enums\AlertEvent;
use App\Enums\MonitorStatus;
use App\Jobs\SendAlert;
use App\Models\NotificationChannel;
use App\Models\Site;
use App\Models\User;
use App\Livewire\Sites\ShowSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class SitePullTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        NotificationChannel::factory()->create();
    }

    public function test_due_sites_are_pulled_with_their_secret(): void
    {
        Http::fake(['shop.example.com/*' => Http::response([
            'users' => ['total' => 900],
            'orders' => ['pending' => 4],
            'events' => [['level' => 'warning', 'title' => 'Stock low']],
        ])]);

        $site = Site::factory()->pulling()->create(['pull_secret' => 's3cret']);

        $this->artisan('pingfox:sites')->assertSuccessful();

        Http::assertSent(fn (Request $request) => $request->url() === 'https://shop.example.com/pingfox/metrics'
            && $request->hasHeader('Authorization', 'Bearer s3cret'));

        $site->refresh();
        $this->assertSame(MonitorStatus::Up, $site->status);
        $this->assertSame(['users.total', 'orders.pending'], $site->metrics()->pluck('key')->all());
        $this->assertSame('Stock low', $site->events()->first()->title);
        $this->assertTrue($site->next_pull_at->isFuture());

        // Not due again yet.
        $this->artisan('pingfox:sites');
        Http::assertSentCount(1);
    }

    public function test_two_failures_in_a_row_mark_the_site_down(): void
    {
        Http::fake(['*' => Http::response('oops', 500)]);
        $site = Site::factory()->pulling()->create();

        $this->artisan('pingfox:sites');
        $this->assertSame(MonitorStatus::Pending, $site->fresh()->status);
        $this->assertSame('HTTP 500 from the metrics URL', $site->fresh()->last_error);

        $this->travel(2)->minutes();
        $this->artisan('pingfox:sites');
        $this->assertSame(MonitorStatus::Down, $site->fresh()->status);
        Queue::assertPushed(SendAlert::class, fn (SendAlert $job) => $job->alert->event === AlertEvent::Down);
    }

    public function test_a_non_object_response_is_an_error(): void
    {
        Http::fake(['*' => Http::response([1, 2, 3])]);
        $site = Site::factory()->pulling()->create();

        $this->artisan('pingfox:sites');

        $this->assertSame('The metrics URL did not return a JSON object', $site->fresh()->last_error);
    }

    public function test_pull_now_from_the_page(): void
    {
        Http::fake(['*' => Http::response(['visits' => 42])]);
        $site = Site::factory()->pulling()->create();

        Livewire::actingAs(User::factory()->create())
            ->test(ShowSite::class, ['site' => $site])
            ->call('pullNow')
            ->assertDispatched('toast');

        $this->assertSame(42.0, $site->metrics()->first()->last_value);
    }
}
