<?php

namespace Tests\Unit;

use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Monitoring\Checkers\PingChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MonitorTest extends TestCase
{
    #[DataProvider('statusCodeRules')]
    public function test_accepted_status_codes(string $rules, int $code, bool $expected): void
    {
        $monitor = new Monitor(['accepted_status_codes' => $rules]);

        $this->assertSame($expected, $monitor->acceptsStatusCode($code));
    }

    public static function statusCodeRules(): array
    {
        return [
            'inside default range' => ['200-399', 301, true],
            'outside default range' => ['200-399', 404, false],
            'single code' => ['200', 200, true],
            'list with range' => ['200-299, 401', 401, true],
            'list misses' => ['200-299,401', 403, false],
            'spaces around dash' => ['200 - 204', 204, true],
        ];
    }

    public function test_target_depends_on_type(): void
    {
        $this->assertSame('https://a.test', (new Monitor(['type' => MonitorType::Http, 'url' => 'https://a.test']))->target);
        $this->assertSame('db.local:3306', (new Monitor(['type' => MonitorType::Port, 'host' => 'db.local', 'port' => 3306]))->target);
        $this->assertSame('10.0.0.1', (new Monitor(['type' => MonitorType::Ping, 'host' => '10.0.0.1']))->target);
    }

    public function test_https_detection(): void
    {
        $this->assertTrue((new Monitor(['type' => MonitorType::Http, 'url' => 'HTTPS://a.test:8443/x']))->isHttps());
        $this->assertFalse((new Monitor(['type' => MonitorType::Http, 'url' => 'http://a.test']))->isHttps());
        $this->assertFalse((new Monitor(['type' => MonitorType::Port, 'host' => 'a.test']))->isHttps());
        $this->assertSame(8443, (new Monitor(['type' => MonitorType::Http, 'url' => 'https://a.test:8443']))->urlPort());
    }

    public function test_ping_host_validation_rejects_options(): void
    {
        $this->assertTrue(PingChecker::isValidHost('example.com'));
        $this->assertTrue(PingChecker::isValidHost('2001:db8::1'));
        $this->assertFalse(PingChecker::isValidHost('-c 1000 example.com'));
        $this->assertFalse(PingChecker::isValidHost('example.com; rm -rf /'));
        $this->assertFalse(PingChecker::isValidHost(''));
    }
}
