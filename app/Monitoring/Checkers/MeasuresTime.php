<?php

namespace App\Monitoring\Checkers;

use Illuminate\Support\Str;

trait MeasuresTime
{
    protected function startTimer(): int
    {
        return hrtime(true);
    }

    protected function elapsedMs(int $start): int
    {
        return (int) round((hrtime(true) - $start) / 1_000_000);
    }

    /** Keep error messages short enough for the database and for alerts. */
    protected function shortMessage(string $message): string
    {
        return Str::limit(trim(preg_replace('/\s+/', ' ', $message)), 240);
    }
}
