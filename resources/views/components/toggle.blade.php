@props(['label' => '', 'hint' => null, 'id' => null])

@php $id ??= 'toggle-'.\Illuminate\Support\Str::random(6); @endphp

<label for="{{ $id }}" class="flex cursor-pointer items-start justify-between gap-4">
    @if ($label !== '' || $hint)
        <span>
            <span class="block text-sm font-medium text-slate-800 dark:text-slate-200">{{ $label }}</span>
            @if ($hint)
                <span class="hint mt-0.5 block">{{ $hint }}</span>
            @endif
        </span>
    @endif
    <span class="relative mt-0.5 inline-flex shrink-0">
        <input type="checkbox" id="{{ $id }}" {{ $attributes->merge(['class' => 'peer sr-only']) }}>
        <span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-emerald-500 peer-focus-visible:ring-4 peer-focus-visible:ring-emerald-500/25 dark:bg-white/10"></span>
        <span class="absolute start-0.5 top-0.5 size-5 rounded-full bg-white shadow transition ltr:peer-checked:translate-x-5 rtl:peer-checked:-translate-x-5"></span>
    </span>
</label>
