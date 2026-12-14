<?php

namespace Tests\Feature;

use App\Enums\AlertEvent;
use App\Http\Middleware\SetLocale;
use App\Jobs\SendAlert;
use App\Models\Monitor;
use App\Models\NotificationChannel;
use App\Models\StatusPage;
use App\Models\User;
use App\Monitoring\CheckResult;
use App\Monitoring\MonitorStateManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        User::factory()->create();
    }

    public function test_english_is_the_default(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('dir="ltr"', false)
            ->assertSee('Sign in');
    }

    public function test_switching_to_arabic_remembers_the_choice(): void
    {
        $this->from('/login')
            ->get('/locale/ar')
            ->assertRedirect('/login')
            ->assertCookie(SetLocale::COOKIE, 'ar')
            ->assertSessionHas('locale', 'ar');
    }

    public function test_arabic_pages_are_right_to_left(): void
    {
        $this->withCookie(SetLocale::COOKIE, 'ar')
            ->get('/login')
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee(__('Sign in', [], 'ar'));

        $this->assertNotSame('Sign in', __('Sign in', [], 'ar'));
    }

    public function test_unknown_locales_are_rejected(): void
    {
        $this->get('/locale/fr')->assertNotFound();
    }

    public function test_status_page_follows_the_visitor_language(): void
    {
        StatusPage::factory()->create(['slug' => 'main']);

        $this->get('/status/main')->assertSee('Powered by');
        $this->withCookie(SetLocale::COOKIE, 'ar')->get('/status/main')->assertSee(__('Powered by', [], 'ar'));
    }

    public function test_alerts_use_the_configured_alerts_language(): void
    {
        Queue::fake();
        config(['pingfox.alerts_locale' => 'ar']);
        NotificationChannel::factory()->create();
        $monitor = Monitor::factory()->create(['name' => 'API']);

        app(MonitorStateManager::class)->record($monitor, CheckResult::down('Unexpected status code 503'));

        Queue::assertPushed(SendAlert::class, fn (SendAlert $job) => $job->alert->event === AlertEvent::Down
            && $job->alert->title === __(':name is DOWN', ['name' => 'API'], 'ar')
            && $job->alert->title !== 'API is DOWN');
    }
}
