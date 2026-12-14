<?php

namespace App\Enums;

enum AlertEvent: string
{
    case Down = 'monitor.down';
    case Recovered = 'monitor.up';
    case SslExpiring = 'ssl.expiring';
    case Warning = 'server.warning';
    case Test = 'test';

    public function emoji(): string
    {
        return match ($this) {
            self::Down => '🔴',
            self::Recovered => '🟢',
            self::SslExpiring => '🔐',
            self::Warning => '⚠️',
            self::Test => '🔔',
        };
    }
}
