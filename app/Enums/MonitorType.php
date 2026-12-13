<?php

namespace App\Enums;

enum MonitorType: string
{
    case Http = 'http';
    case Keyword = 'keyword';
    case Port = 'port';
    case Ping = 'ping';

    public function label(): string
    {
        return match ($this) {
            self::Http => 'HTTP(s)',
            self::Keyword => 'كلمة في الصفحة',
            self::Port => 'منفذ TCP',
            self::Ping => 'Ping',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Http => 'bi-globe2',
            self::Keyword => 'bi-search',
            self::Port => 'bi-plug',
            self::Ping => 'bi-broadcast',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Http => 'يتأكد إن الموقع بيرد بكود سليم',
            self::Keyword => 'يدوّر على كلمة جوه الصفحة',
            self::Port => 'يتأكد إن منفذ مفتوح (DB، SSH، SMTP…)',
            self::Ping => 'يتأكد إن الجهاز أو السيرفر بيرد',
        };
    }

    public function usesUrl(): bool
    {
        return in_array($this, [self::Http, self::Keyword], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type) => [$type->value => $type->label()])->all();
    }
}
