@props(['value'])

@if ($value === null)
    <span {{ $attributes->class('text-secondary') }}>—</span>
@else
    <span {{ $attributes->class([
        'fw-semibold ltr',
        'text-success' => $value >= 99,
        'text-warning' => $value < 99 && $value >= 95,
        'text-danger' => $value < 95,
    ]) }}>{{ rtrim(rtrim(number_format($value, 2), '0'), '.') }}%</span>
@endif
