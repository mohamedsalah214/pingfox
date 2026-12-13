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
            self::Up => __('Up'),
            self::Down => __('Down'),
            self::Pending => __('Pending'),
            self::Paused => __('Paused'),
        };
    }

    /** Tailwind classes for the small status dot (with a glow). */
    public function dotClass(): string
    {
        return match ($this) {
            self::Up => 'bg-emerald-500 shadow-[0_0_0_4px_rgba(16,185,129,.18)]',
            self::Down => 'bg-rose-500 shadow-[0_0_0_4px_rgba(244,63,94,.22)]',
            self::Pending => 'bg-slate-400 shadow-[0_0_0_4px_rgba(148,163,184,.18)]',
            self::Paused => 'bg-amber-500 shadow-[0_0_0_4px_rgba(245,158,11,.18)]',
        };
    }

    /** Tailwind classes for a status pill. */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Up => 'bg-emerald-500/10 text-emerald-700 ring-1 ring-inset ring-emerald-500/20 dark:text-emerald-300',
            self::Down => 'bg-rose-500/10 text-rose-700 ring-1 ring-inset ring-rose-500/25 dark:text-rose-300',
            self::Pending => 'bg-slate-500/10 text-slate-600 ring-1 ring-inset ring-slate-500/20 dark:text-slate-300',
            self::Paused => 'bg-amber-500/10 text-amber-700 ring-1 ring-inset ring-amber-500/25 dark:text-amber-300',
        };
    }

    /** Hex colour for charts and sparklines. */
    public function hex(): string
    {
        return match ($this) {
            self::Up => '#10b981',
            self::Down => '#f43f5e',
            self::Pending => '#94a3b8',
            self::Paused => '#f59e0b',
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
