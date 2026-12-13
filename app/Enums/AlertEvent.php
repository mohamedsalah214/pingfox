<?php

namespace App\Enums;

enum AlertEvent: string
{
    case Down = 'monitor.down';
    case Recovered = 'monitor.up';
    case SslExpiring = 'ssl.expiring';
    case Test = 'test';

    public function emoji(): string
    {
        return match ($this) {
            self::Down => '🔴',
            self::Recovered => '🟢',
            self::SslExpiring => '🔐',
            self::Test => '🔔',
        };
    }
}
