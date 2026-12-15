@props(['invalid' => false])

{{-- A password field with a show / hide button. Extra attributes (id, wire:model…) go on the input. --}}
<div {{ $attributes->only('class')->class(['relative']) }} x-data="{ show: false }">
    <input type="password" :type="show ? 'text' : 'password'"
           {{ $attributes->except('class')->class(['input ltr pe-11', 'input-invalid' => $invalid]) }}>
    <button type="button" class="absolute inset-y-0 end-0 flex w-11 items-center justify-center rounded-e-xl text-slate-400 transition hover:text-slate-700 dark:hover:text-white"
            @click="show = !show" :aria-pressed="show.toString()"
            :aria-label="show ? @js(__('Hide password')) : @js(__('Show password'))" :title="show ? @js(__('Hide password')) : @js(__('Show password'))">
        <i class="bi" :class="show ? 'bi-eye-slash' : 'bi-eye'" aria-hidden="true"></i>
    </button>
</div>
