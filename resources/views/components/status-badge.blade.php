@props(['status'])

<span {{ $attributes->class(['badge rounded-pill d-inline-flex align-items-center gap-1', 'text-bg-'.$status->color()]) }}>
    <i class="bi {{ $status->icon() }}"></i> {{ $status->label() }}
</span>
