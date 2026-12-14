<?php

namespace Tests\Feature;

use App\Livewire\Sites\ShowSite;
use App\Livewire\Sites\SiteForm;
use App\Models\Site;
use App\Models\User;
use App\Sites\SiteReportRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class SitePagesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->user = User::factory()->create();
    }

    private function siteWithData(): Site
    {
        $site = Site::factory()->create(['name' => 'Online store']);
        $recorder = app(SiteReportRecorder::class);

        $this->travel(-3)->hours();
        $recorder->record($site, ['metrics' => ['orders' => ['today' => 10], 'revenue' => 1200]]);
        $this->travelBack();
        $recorder->record($site, ['metrics' => ['orders' => ['today' => 14], 'revenue' => 1500], 'events' => [['level' => 'error', 'title' => 'Payment failed']]]);

        return $site->fresh();
    }

    public function test_pages_render_in_both_languages(): void
    {
        $site = $this->siteWithData();

        $this->actingAs($this->user)->get('/sites')->assertOk()->assertSee('Online store')->assertSee('Orders today');
        $this->actingAs($this->user)->get("/sites/{$site->id}")->assertOk()->assertSee('Payment failed')->assertSee('1,500');
        $this->actingAs($this->user)->get('/sites/create')->assertOk();
        $this->actingAs($this->user)->get("/sites/{$site->id}/edit")->assertOk();

        $this->withCookie(\App\Http\Middleware\SetLocale::COOKIE, 'ar')
            ->actingAs($this->user)->get("/sites/{$site->id}")->assertOk()->assertSee(__('Events', [], 'ar'));
    }

    public function test_creating_a_pull_site(): void
    {
        Livewire::actingAs($this->user)->test(SiteForm::class)
            ->set('name', 'Blog')
            ->set('mode', 'pull')
            ->set('pull_url', 'https://blog.example.com/pingfox/metrics')
            ->set('pull_secret', 'abc')
            ->call('save')
            ->assertHasNoErrors();

        $site = Site::firstWhere('name', 'Blog');
        $this->assertTrue($site->pulls());
        $this->assertSame('abc', $site->pull_secret);

        // Saving again with an empty secret keeps it.
        Livewire::actingAs($this->user)->test(SiteForm::class, ['site' => $site])
            ->set('name', 'Blog 2')
            ->call('save');

        $this->assertSame('abc', $site->fresh()->pull_secret);
    }

    public function test_metrics_can_be_edited_charted_and_get_rules(): void
    {
        $site = $this->siteWithData();
        $metric = $site->metrics()->firstWhere('key', 'revenue');

        Livewire::actingAs($this->user)->test(ShowSite::class, ['site' => $site])
            ->call('editMetric', $metric->id)
            ->set('metricLabel', 'Revenue')
            ->set('metricFormat', 'money')
            ->set('metricUnit', 'EGP')
            ->set('metricPinned', true)
            ->call('saveMetric')
            ->assertHasNoErrors()
            ->call('toggleChart', 'revenue')
            ->assertSet('chartKeys', ['orders.today', 'revenue'])
            ->call('setRange', '7d')
            ->set('ruleKey', 'revenue')
            ->set('ruleOperator', '<')
            ->set('ruleThreshold', '500')
            ->call('addRule')
            ->assertHasNoErrors()
            ->assertSee('1,500 EGP');

        $metric->refresh();
        $this->assertTrue($metric->is_pinned);
        $this->assertSame('1,500 EGP', $metric->display());
        $this->assertSame(1, $site->rules()->count());
    }

    public function test_guests_cannot_see_sites(): void
    {
        $site = Site::factory()->create();

        $this->get('/sites')->assertRedirect('/login');
        $this->get("/sites/{$site->id}")->assertRedirect('/login');
    }
}
