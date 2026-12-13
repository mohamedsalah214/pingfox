@props(['values' => [], 'color' => '#10b981', 'height' => 48])

@php
    // Server-rendered SVG sparkline: no JS, so it updates instantly with Livewire.
    $points = collect($values)->values();
    $numbers = $points->filter(fn ($v) => $v !== null);
    $width = 300;
    $id = 'spark-'.\Illuminate\Support\Str::random(6);

    $line = '';
    $area = '';

    if ($numbers->count() >= 2) {
        $max = max($numbers->max(), 1);
        $min = $numbers->min();
        $range = max($max - $min, $max * 0.15, 1);
        $step = $width / max($points->count() - 1, 1);
        $y = fn ($v) => round($height - 4 - (($v - $min) / $range) * ($height - 10), 2);

        $coords = $points->map(fn ($v, $i) => $v === null ? null : [round($i * $step, 2), $y($v)])->filter()->values();

        $line = 'M'.$coords->map(fn ($c) => $c[0].' '.$c[1])->implode(' L');
        $area = $line.' L'.$coords->last()[0].' '.$height.' L'.$coords->first()[0].' '.$height.' Z';
    }
@endphp

<svg {{ $attributes->class('block w-full') }} viewBox="0 0 {{ $width }} {{ $height }}" preserveAspectRatio="none" style="height: {{ $height }}px" aria-hidden="true">
    @if ($line)
        <defs>
            <linearGradient id="{{ $id }}" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="{{ $color }}" stop-opacity=".28"/>
                <stop offset="1" stop-color="{{ $color }}" stop-opacity="0"/>
            </linearGradient>
        </defs>
        <path d="{{ $area }}" fill="url(#{{ $id }})"/>
        <path d="{{ $line }}" fill="none" stroke="{{ $color }}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
    @else
        <line x1="0" y1="{{ $height / 2 }}" x2="{{ $width }}" y2="{{ $height / 2 }}" stroke="currentColor" stroke-opacity=".15" stroke-dasharray="4 4" vector-effect="non-scaling-stroke"/>
    @endif
</svg>
