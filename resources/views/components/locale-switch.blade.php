@php
    $current = app()->getLocale();
    $other = collect(config('raqib.locales'))->except($current)->keys()->first();
@endphp

@if ($other)
    <a href="{{ route('locale', $other) }}" {{ $attributes->class('btn btn-ghost btn-sm') }} hreflang="{{ $other }}" title="{{ __('Language') }}">
        <i class="bi bi-translate"></i>
        <span>{{ __(config('raqib.locales.'.$other), [], $other) }}</span>
    </a>
@endif
