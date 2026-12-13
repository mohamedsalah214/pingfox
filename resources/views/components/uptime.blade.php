@props(['value'])

@if ($value === null)
    <span {{ $attributes->class('text-slate-400 dark:text-slate-500') }}>—</span>
@else
    <span {{ $attributes->class([
        'ltr font-semibold tabular-nums',
        'text-emerald-600 dark:text-emerald-400' => $value >= 99,
        'text-amber-600 dark:text-amber-400' => $value < 99 && $value >= 95,
        'text-rose-600 dark:text-rose-400' => $value < 95,
    ]) }}>{{ rtrim(rtrim(number_format($value, 2), '0'), '.') }}%</span>
@endif
