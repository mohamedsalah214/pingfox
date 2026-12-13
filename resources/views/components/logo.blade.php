@props(['size' => 'size-9'])

<span {{ $attributes->class(['relative inline-flex shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-400 to-teal-600 text-white shadow-lg shadow-emerald-500/30', $size]) }}>
    <svg viewBox="0 0 32 32" class="size-[70%]" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M3 17h6.5l2.8-6.5 4.2 12 2.8-5.5H29"/>
    </svg>
</span>
