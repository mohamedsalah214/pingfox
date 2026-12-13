@props(['segments' => [], 'size' => 168, 'stroke' => 14])

@php
    // segments: [['value' => 5, 'color' => '#10b981'], ...]
    $radius = ($size - $stroke) / 2;
    $circumference = 2 * M_PI * $radius;
    $total = max(collect($segments)->sum('value'), 0);
    $offset = 0;
    $gap = $total > 0 && collect($segments)->where('value', '>', 0)->count() > 1 ? 4 : 0;
@endphp

<div {{ $attributes->class('relative inline-flex items-center justify-center') }} style="width: {{ $size }}px; height: {{ $size }}px">
    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 {{ $size }} {{ $size }}" class="-rotate-90">
        <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $radius }}" fill="none" stroke="currentColor"
                class="text-slate-100 dark:text-white/[0.06]" stroke-width="{{ $stroke }}"/>
        @if ($total > 0)
            @foreach ($segments as $segment)
                @continue($segment['value'] <= 0)
                @php $length = $segment['value'] / $total * $circumference; @endphp
                <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $radius }}" fill="none"
                        stroke="{{ $segment['color'] }}" stroke-width="{{ $stroke }}" stroke-linecap="round"
                        stroke-dasharray="{{ max($length - $gap, 0.01) }} {{ $circumference }}"
                        stroke-dashoffset="{{ -$offset }}"
                        style="transition: stroke-dasharray .6s ease, stroke-dashoffset .6s ease"/>
                @php $offset += $length; @endphp
            @endforeach
        @endif
    </svg>
    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
        {{ $slot }}
    </div>
</div>
