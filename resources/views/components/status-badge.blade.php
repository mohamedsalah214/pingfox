@props(['status'])

<span {{ $attributes->class(['chip', $status->badgeClass()]) }}>
    <span class="size-1.5 rounded-full bg-current"></span>
    {{ $status->label() }}
</span>
