<div class="mx-auto max-w-2xl">
    <a href="{{ $server ? route('servers.show', $server) : route('servers.index') }}" class="mb-5 inline-flex items-center gap-1.5 text-sm text-slate-500 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
        <i class="bi bi-arrow-left rtl:rotate-180"></i> {{ $server ? $server->name : __('Servers') }}
    </a>

    <h1 class="mb-8 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">
        {{ $server ? __('Edit server') : __('New server') }}
    </h1>

    <form wire:submit="save" novalidate class="space-y-6">
        <section class="panel p-6">
            <label class="label" for="name">{{ __('Name') }}</label>
            <input type="text" id="name" @class(['input', 'input-invalid' => $errors->has('name')]) wire:model="name" placeholder="{{ __('e.g. Production VPS') }}" autofocus>
            @error('name') <p class="error">{{ $message }}</p> @enderror
        </section>

        <section class="panel p-6">
            <h2 class="panel-title mb-1">{{ __('Alerts') }}</h2>
            <p class="hint mb-5 mt-0">{{ __('CPU and memory alert when the 5-minute average crosses the line; disks alert right away.') }}</p>

            <div class="grid gap-5 sm:grid-cols-2">
                @foreach (['cpu_threshold' => [__('CPU above'), 'bi-cpu'], 'ram_threshold' => [__('Memory above'), 'bi-memory'], 'disk_threshold' => [__('Disk above'), 'bi-device-hdd']] as $field => [$label, $icon])
                    <div>
                        <label class="label" for="{{ $field }}"><i class="bi {{ $icon }} me-1 text-slate-400"></i>{{ $label }}</label>
                        <div class="flex gap-2">
                            <input type="number" id="{{ $field }}" @class(['input ltr', 'input-invalid' => $errors->has($field)]) wire:model="{{ $field }}" min="10" max="100">
                            <span class="input-addon">%</span>
                        </div>
                        @error($field) <p class="error">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <div>
                    <label class="label" for="offline_after_seconds"><i class="bi bi-wifi-off me-1 text-slate-400"></i>{{ __('Offline after') }}</label>
                    <div class="flex gap-2">
                        <input type="number" id="offline_after_seconds" @class(['input ltr', 'input-invalid' => $errors->has('offline_after_seconds')]) wire:model="offline_after_seconds" min="60">
                        <span class="input-addon">{{ __('sec') }}</span>
                    </div>
                    @error('offline_after_seconds') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <section class="panel p-6">
            <x-toggle wire:model="is_active" :label="__('Monitoring enabled')" />
        </section>

        <div class="flex gap-3">
            <button type="submit" class="btn btn-primary px-8" wire:loading.attr="disabled" wire:target="save">
                <i class="bi bi-check2-circle"></i> {{ $server ? __('Save') : __('Add server') }}
            </button>
            <a href="{{ $server ? route('servers.show', $server) : route('servers.index') }}" class="btn text-slate-500 hover:text-slate-800 dark:hover:text-white">{{ __('Cancel') }}</a>
        </div>
    </form>
</div>
