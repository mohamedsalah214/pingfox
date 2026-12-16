<?php

namespace App\Enums;

enum MonitorType: string
{
    case Http = 'http';
    case Keyword = 'keyword';
    case Port = 'port';
    case Ping = 'ping';
    case Push = 'push';

    public function label(): string
    {
        return match ($this) {
            self::Http => __('HTTP(s)'),
            self::Keyword => __('Keyword'),
            self::Port => __('TCP port'),
            self::Ping => __('Ping'),
            self::Push => __('Cron job'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Http => 'bi-globe2',
            self::Keyword => 'bi-search',
            self::Port => 'bi-plug',
            self::Ping => 'bi-broadcast',
            self::Push => 'bi-alarm',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Http => __('Checks the site answers with a healthy status code'),
            self::Keyword => __('Looks for a word on the page'),
            self::Port => __('Checks a port is open (DB, SSH, SMTP…)'),
            self::Ping => __('Checks a server or device replies'),
            self::Push => __('Your job calls Pingfox on every run; alerts when a run is missed'),
        };
    }

    public function usesUrl(): bool
    {
        return in_array($this, [self::Http, self::Keyword], true);
    }

    /** Pingfox does not call anything: the job calls Pingfox (a heartbeat). */
    public function isPush(): bool
    {
        return $this === self::Push;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type) => [$type->value => $type->label()])->all();
    }
}
