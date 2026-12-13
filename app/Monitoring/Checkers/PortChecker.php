<?php

namespace App\Monitoring\Checkers;

use App\Models\Monitor;
use App\Monitoring\CheckResult;

class PortChecker implements Checker
{
    use MeasuresTime;

    public function check(Monitor $monitor): CheckResult
    {
        $port = (int) $monitor->port;
        $errno = 0;
        $errstr = '';
        $start = $this->startTimer();

        $socket = @fsockopen((string) $monitor->host, $port, $errno, $errstr, $monitor->timeout_seconds);
        $elapsed = $this->elapsedMs($start);

        if ($socket === false) {
            $reason = $errstr !== '' ? $errstr : 'no response';

            return CheckResult::down($this->shortMessage("Cannot connect to port {$port}: {$reason}"), $elapsed);
        }

        fclose($socket);

        return CheckResult::up($elapsed, null, "Port {$port} is open");
    }
}
