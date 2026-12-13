<?php

namespace Tests\Feature;

use App\Models\Monitor;
use App\Monitoring\Checkers\HttpChecker;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HttpCheckerTest extends TestCase
{
    private function check(Monitor $monitor)
    {
        return app(HttpChecker::class)->check($monitor);
    }

    public function test_up_when_status_code_is_accepted(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);

        $result = $this->check(Monitor::factory()->make());

        $this->assertTrue($result->isUp);
        $this->assertSame(200, $result->statusCode);
        $this->assertNotNull($result->responseTimeMs);
    }

    public function test_down_when_status_code_is_not_accepted(): void
    {
        Http::fake(['*' => Http::response('boom', 503)]);

        $result = $this->check(Monitor::factory()->make());

        $this->assertFalse($result->isUp);
        $this->assertSame(503, $result->statusCode);
        $this->assertStringContainsString('503', $result->message);
    }

    public function test_custom_accepted_codes(): void
    {
        Http::fake(['*' => Http::response('', 401)]);

        $result = $this->check(Monitor::factory()->make(['accepted_status_codes' => '200-299,401']));

        $this->assertTrue($result->isUp);
    }

    public function test_keyword_must_exist(): void
    {
        Http::fake(['*' => Http::response('<h1>Welcome back</h1>', 200)]);

        $this->assertTrue($this->check(Monitor::factory()->keyword('Welcome')->make())->isUp);
        $this->assertFalse($this->check(Monitor::factory()->keyword('Dashboard')->make())->isUp);
    }

    public function test_keyword_must_not_exist(): void
    {
        Http::fake(['*' => Http::response('Fatal error: database is down', 200)]);

        $result = $this->check(Monitor::factory()->keyword('Fatal error', shouldExist: false)->make());

        $this->assertFalse($result->isUp);
    }

    public function test_connection_errors_mark_the_monitor_down(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));

        $result = $this->check(Monitor::factory()->make());

        $this->assertFalse($result->isUp);
        $this->assertStringContainsString('timed out', $result->message);
    }
}
