<?php

namespace App\Enums;

enum MonitorStatus: string
{
    case Up = 'up';
    case Down = 'down';
    case Pending = 'pending';
    case Paused = 'paused';

    public function label(): string
    {
        return match ($this) {
            self::Up => 'يعمل',
            self::Down => 'معطّل',
            self::Pending => 'بانتظار الفحص',
            self::Paused => 'متوقف مؤقتًا',
        };
    }

    /** Bootstrap contextual colour. */
    public function color(): string
    {
        return match ($this) {
            self::Up => 'success',
            self::Down => 'danger',
            self::Pending => 'secondary',
            self::Paused => 'warning',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Up => 'bi-check-circle-fill',
            self::Down => 'bi-x-circle-fill',
            self::Pending => 'bi-hourglass-split',
            self::Paused => 'bi-pause-circle-fill',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status) => [$status->value => $status->label()])->all();
    }
}
