<?php

namespace App\Monitoring\Checkers;

use App\Models\Monitor;
use App\Monitoring\CheckResult;
use Illuminate\Support\Facades\Process;
use Throwable;

/**
 * ICMP ping through the system `ping` binary (works on Linux, macOS and Windows,
 * no root needed). The host is passed as a separate argument, never through a shell.
 */
class PingChecker implements Checker
{
    use MeasuresTime;

    public function check(Monitor $monitor): CheckResult
    {
        $host = trim((string) $monitor->host);

        if (! self::isValidHost($host)) {
            return CheckResult::down('اسم الخادم غير صالح');
        }

        $timeout = max(1, $monitor->timeout_seconds);
        $start = $this->startTimer();

        try {
            $result = Process::timeout($timeout + 5)->run($this->command($host, $timeout));
        } catch (Throwable $e) {
            return CheckResult::down($this->shortMessage($e->getMessage()), $this->elapsedMs($start));
        }

        $elapsed = $this->elapsedMs($start);
        $output = $result->output();

        // Windows returns exit code 0 for "Destination host unreachable", so require a TTL line there.
        $reachable = $result->successful()
            && (PHP_OS_FAMILY !== 'Windows' || stripos($output, 'TTL=') !== false);

        if (! $reachable) {
            return CheckResult::down("لا يوجد رد على ping من {$host}", $elapsed);
        }

        $time = preg_match('/time[=<]\s*([\d.,]+)\s*ms/i', $output, $m)
            ? (int) round((float) str_replace(',', '.', $m[1]))
            : $elapsed;

        return CheckResult::up($time, null, "رد من {$host} خلال {$time}ms");
    }

    /** @return list<string> */
    protected function command(string $host, int $timeout): array
    {
        return match (PHP_OS_FAMILY) {
            'Windows' => ['ping', '-n', '1', '-w', (string) ($timeout * 1000), $host],
            'Darwin' => ['ping', '-c', '1', '-t', (string) $timeout, $host],
            default => ['ping', '-c', '1', '-W', (string) $timeout, $host],
        };
    }

    /** Hostname, IPv4 or IPv6 — and never something `ping` could read as an option. */
    public static function isValidHost(string $host): bool
    {
        return $host !== ''
            && ! str_starts_with($host, '-')
            && (bool) preg_match('/^[A-Za-z0-9][A-Za-z0-9.\-:]*$/', $host);
    }
}
