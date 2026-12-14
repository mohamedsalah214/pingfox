@props(['label', 'value' => null, 'threshold' => 90, 'detail' => null, 'icon' => null])

@php
    $v = $value === null ? null : max(0, min(100, (float) $value));
    $bar = match (true) {
        $v === null => 'bg-slate-300 dark:bg-white/10',
        $v >= $threshold => 'bg-rose-500',
        $v >= $threshold - 15 => 'bg-amber-500',
        default => 'bg-emerald-500',
    };
@endphp

<div {{ $attributes }}>
    <div class="mb-1.5 flex items-baseline justify-between gap-2 text-xs">
        <span class="font-medium text-slate-600 dark:text-slate-300">
            @if ($icon)<i class="bi {{ $icon }} me-1 text-slate-400"></i>@endif{{ $label }}
        </span>
        <span class="truncate text-slate-500 dark:text-slate-400">
            <span class="ltr font-semibold tabular-nums text-slate-900 dark:text-white">{{ $v === null ? '—' : rtrim(rtrim(number_format($v, 1), '0'), '.').'%' }}</span>
            @if ($detail)<span class="ltr ms-1">{{ $detail }}</span>@endif
        </span>
    </div>
    <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-white/[0.06]">
        <div class="h-full rounded-full transition-all duration-700 {{ $bar }}" style="width: {{ $v ?? 0 }}%"></div>
    </div>
</div>
