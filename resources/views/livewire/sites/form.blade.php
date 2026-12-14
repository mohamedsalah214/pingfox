<div class="mx-auto max-w-2xl">
    <a href="{{ $site ? route('sites.show', $site) : route('sites.index') }}" class="mb-5 inline-flex items-center gap-1.5 text-sm text-slate-500 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
        <i class="bi bi-arrow-left rtl:rotate-180"></i> {{ $site ? $site->name : __('Sites') }}
    </a>

    <h1 class="mb-8 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">
        {{ $site ? __('Edit site') : __('New site') }}
    </h1>

    <form wire:submit="save" novalidate class="space-y-6">
        <section class="panel space-y-5 p-6">
            <div>
                <label class="label" for="name">{{ __('Name') }}</label>
                <input type="text" id="name" @class(['input', 'input-invalid' => $errors->has('name')]) wire:model="name" placeholder="{{ __('e.g. Online store') }}" autofocus>
                @error('name') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="url">{{ __('Site address') }} <span class="font-normal text-slate-400">({{ __('optional') }})</span></label>
                <input type="url" id="url" @class(['input ltr', 'input-invalid' => $errors->has('url')]) wire:model="url" placeholder="https://shop.example.com">
                <p class="hint">{{ __('Used for the "Open site" button, so you can jump straight to it.') }}</p>
                @error('url') <p class="error">{{ $message }}</p> @enderror
            </div>
        </section>

        <section class="panel p-6">
            <h2 class="panel-title mb-1">{{ __('How does the data get here?') }}</h2>
            <p class="hint mb-5 mt-0">{{ __('Send any numbers you like. Pingfox learns each one the first time it arrives, so nothing has a fixed name.') }}</p>

            <div class="grid gap-3 sm:grid-cols-2">
                @foreach (['push' => ['bi-send', __('The site pushes'), __('Your code posts numbers and events to Pingfox, e.g. every minute.')], 'pull' => ['bi-cloud-download', __('Pingfox pulls'), __('Your site exposes a JSON URL and Pingfox reads it on a schedule.')]] as $value => [$icon, $title, $text])
                    <label @class([
                        'flex cursor-pointer gap-3 rounded-xl border p-4 transition',
                        'border-emerald-500 bg-emerald-500/[0.06] ring-1 ring-emerald-500' => $mode === $value,
                        'border-slate-200 hover:border-slate-300 dark:border-white/10 dark:hover:border-white/20' => $mode !== $value,
                    ])>
                        <input type="radio" class="sr-only" name="mode" value="{{ $value }}" wire:model.live="mode">
                        <i class="bi {{ $icon }} mt-0.5 text-lg text-emerald-600 dark:text-emerald-400"></i>
                        <span>
                            <span class="block font-semibold text-slate-900 dark:text-white">{{ $title }}</span>
                            <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">{{ $text }}</span>
                        </span>
                    </label>
                @endforeach
            </div>

            @if ($mode === 'pull')
                <div class="mt-6 space-y-5">
                    <div>
                        <label class="label" for="pull_url">{{ __('Metrics URL') }}</label>
                        <input type="url" id="pull_url" @class(['input ltr', 'input-invalid' => $errors->has('pull_url')]) wire:model="pull_url" placeholder="https://shop.example.com/pingfox/metrics">
                        <p class="hint">{{ __('Must return a JSON object. Numbers anywhere inside it become metrics.') }}</p>
                        @error('pull_url') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="label" for="pull_secret">{{ __('Secret') }} <span class="font-normal text-slate-400">({{ __('optional') }})</span></label>
                            <input type="password" id="pull_secret" @class(['input ltr', 'input-invalid' => $errors->has('pull_secret')]) wire:model="pull_secret" autocomplete="new-password"
                                   placeholder="{{ $hasSecret ? __('Saved — leave empty to keep it') : '' }}">
                            <p class="hint">{{ __('Sent as "Authorization: Bearer …" so only Pingfox can read the URL.') }}</p>
                            @error('pull_secret') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="pull_interval_seconds">{{ __('Every') }}</label>
                            <div class="flex gap-2">
                                <input type="number" id="pull_interval_seconds" @class(['input ltr', 'input-invalid' => $errors->has('pull_interval_seconds')]) wire:model="pull_interval_seconds" min="60">
                                <span class="input-addon">{{ __('sec') }}</span>
                            </div>
                            @error('pull_interval_seconds') <p class="error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            @endif
        </section>

        <section class="panel p-6">
            <h2 class="panel-title mb-5">{{ __('Alerts') }}</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="notify_events">{{ __('Alert me about events') }}</label>
                    <select id="notify_events" class="input" wire:model="notify_events">
                        <option value="error">{{ __('Errors only') }}</option>
                        <option value="warning">{{ __('Warnings and errors') }}</option>
                        <option value="none">{{ __('Never') }}</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="offline_after_seconds">{{ __('Alert if no data for') }}</label>
                    <div class="flex gap-2">
                        <input type="number" id="offline_after_seconds" @class(['input ltr', 'input-invalid' => $errors->has('offline_after_seconds')]) wire:model="offline_after_seconds" min="120">
                        <span class="input-addon">{{ __('sec') }}</span>
                    </div>
                    @error('offline_after_seconds') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>
            <p class="hint">{{ __('Alerts on numbers (like "orders today below 1") are set on the site page, once data arrives.') }}</p>
        </section>

        <section class="panel p-6">
            <x-toggle wire:model="is_active" :label="__('Monitoring enabled')" />
        </section>

        <div class="flex gap-3">
            <button type="submit" class="btn btn-primary px-8" wire:loading.attr="disabled" wire:target="save">
                <i class="bi bi-check2-circle"></i> {{ $site ? __('Save') : __('Add site') }}
            </button>
            <a href="{{ $site ? route('sites.show', $site) : route('sites.index') }}" class="btn text-slate-500 hover:text-slate-800 dark:hover:text-white">{{ __('Cancel') }}</a>
        </div>
    </form>
</div>
