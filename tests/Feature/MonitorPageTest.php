<?php

namespace Tests\Feature;

use App\Models\Heartbeat;
use App\Models\Monitor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_monitor_page_renders_with_paginated_history(): void
    {
        $this->actingAs(User::factory()->create());
        $monitor = Monitor::factory()->create();

        foreach (range(1, 40) as $i) {
            Heartbeat::create(['monitor_id' => $monitor->id, 'is_up' => true, 'response_time_ms' => 100 + $i, 'checked_at' => now()->subMinutes($i)]);
        }

        $this->get("/monitors/{$monitor->id}")->assertOk()->assertSee('Page 1 of 3');
        $this->get('/locale/ar');
        $this->withCookie(\App\Http\Middleware\SetLocale::COOKIE, 'ar')->get("/monitors/{$monitor->id}")->assertOk()->assertSee(__('Page :current of :last', ['current' => 1, 'last' => 3], 'ar'));
    }
}
