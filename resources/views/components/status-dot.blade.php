@props(['status', 'size' => 'size-2.5'])

<span {{ $attributes->class(['relative inline-flex shrink-0', $size]) }}>
    @if ($status === \App\Enums\MonitorStatus::Down)
        <span class="absolute inline-flex size-full animate-ping rounded-full bg-rose-500 opacity-60"></span>
    @endif
    <span class="relative inline-flex size-full rounded-full {{ $status->dotClass() }}"></span>
</span>
