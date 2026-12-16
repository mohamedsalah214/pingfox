<div>
    <a href="{{ $monitor ? route('monitors.show', $monitor) : route('monitors.index') }}" class="mb-5 inline-flex items-center gap-1.5 text-sm text-slate-500 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
        <i class="bi bi-arrow-left rtl:rotate-180"></i> {{ $monitor ? $monitor->name : __('All monitors') }}
    </a>

    <h1 class="mb-8 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">
        {{ $monitor ? __('Edit monitor') : __('New monitor') }}
    </h1>

    <form wire:submit="save" novalidate class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Type --}}
            <section class="panel p-6">
                <h2 class="panel-title mb-4">{{ __('Monitor type') }}</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (\App\Enums\MonitorType::cases() as $option)
                        <label class="choice">
                            <input type="radio" class="sr-only" value="{{ $option->value }}" wire:model.live="type">
                            <span class="flex items-center gap-2.5 text-sm font-semibold text-slate-900 dark:text-white">
                                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-white/[0.06] dark:text-slate-300">
                                    <i class="bi {{ $option->icon() }}"></i>
                                </span>
                                {{ $option->label() }}
                            </span>
                            <span class="text-xs text-slate-500 dark:text-slate-400">{{ $option->description() }}</span>
                        </label>
                    @endforeach
                </div>
            </section>

            {{-- Target --}}
            <section class="panel space-y-5 p-6">
                <h2 class="panel-title">{{ __('Target') }}</h2>

                <div>
                    <label class="label" for="name">{{ __('Name') }}</label>
                    <input type="text" id="name" @class(['input', 'input-invalid' => $errors->has('name')]) wire:model="name" placeholder="{{ __('e.g. Company website') }}">
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>

                @if ($usesUrl)
                    <div>
                        <label class="label" for="url">{{ __('URL') }}</label>
                        <input type="url" id="url" @class(['input ltr', 'input-invalid' => $errors->has('url')]) wire:model="url" placeholder="https://example.com">
                        @error('url') <p class="error">{{ $message }}</p> @enderror
                    </div>
                @elseif ($isPush)
                    <div class="flex items-start gap-3 rounded-xl bg-emerald-500/[0.06] p-4 text-sm text-slate-600 dark:text-slate-300">
                        <i class="bi bi-alarm mt-0.5 text-emerald-600 dark:text-emerald-400"></i>
                        <p>{{ __('Pingfox gives this monitor its own URL. Call it at the end of every run of your job (cron, Laravel scheduler, backup script…). If a run is missed or reports a failure, you get an alert. The URL is shown after you save.') }}</p>
                    </div>
                @else
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div @class(['sm:col-span-2' => $type === 'port', 'sm:col-span-3' => $type !== 'port'])>
                            <label class="label" for="host">{{ __('Host') }}</label>
                            <input type="text" id="host" @class(['input ltr', 'input-invalid' => $errors->has('host')]) wire:model="host" placeholder="example.com / 192.168.1.10">
                            @error('host') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        @if ($type === 'port')
                            <div>
                                <label class="label" for="port">{{ __('Port') }}</label>
                                <input type="number" id="port" @class(['input ltr', 'input-invalid' => $errors->has('port')]) wire:model="port" placeholder="3306" min="1" max="65535">
                                @error('port') <p class="error">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    </div>
                @endif

                @if ($type === 'keyword')
                    <div>
                        <label class="label" for="keyword">{{ __('Keyword') }}</label>
                        <input type="text" id="keyword" @class(['input', 'input-invalid' => $errors->has('keyword')]) wire:model="keyword" placeholder="{{ __('e.g. Sign in') }}">
                        @error('keyword') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <x-toggle wire:model="keyword_should_exist" :label="__('The keyword must be on the page')"
                              :hint="__('Turn off to get alerted when the word appears instead, e.g. “Error” or “Maintenance”.')" />
                @endif
            </section>

            {{-- Settings --}}
            <section class="panel p-6">
                <h2 class="panel-title mb-5">{{ __('Check settings') }}</h2>
                <div class="grid gap-5 sm:grid-cols-3">
                    @if ($isPush)
                    <div>
                        <label class="label" for="push_every">{{ __('The job runs every') }}</label>
                        <div class="flex gap-2">
                            <input type="number" id="push_every" @class(['input ltr min-w-0', 'input-invalid' => $errors->has('push_every') || $errors->has('interval_seconds')]) wire:model="push_every" min="1">
                            <select class="input w-auto" wire:model="push_unit" aria-label="{{ __('Unit') }}">
                                <option value="minutes">{{ __('minutes') }}</option>
                                <option value="hours">{{ __('hours') }}</option>
                                <option value="days">{{ __('days') }}</option>
                            </select>
                        </div>
                        @error('push_every') <p class="error">{{ $message }}</p> @enderror
                        @error('interval_seconds') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="grace_minutes">{{ __('Grace time') }}</label>
                        <div class="flex gap-2">
                            <input type="number" id="grace_minutes" @class(['input ltr', 'input-invalid' => $errors->has('grace_minutes')]) wire:model="grace_minutes" min="1" max="1440">
                            <span class="input-addon">{{ __('min') }}</span>
                        </div>
                        @error('grace_minutes') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    @else
                    <div>
                        <label class="label" for="interval_seconds">{{ __('Check every') }}</label>
                        <div class="flex gap-2">
                            <input type="number" id="interval_seconds" @class(['input ltr', 'input-invalid' => $errors->has('interval_seconds')]) wire:model="interval_seconds" min="{{ config('pingfox.min_interval_seconds') }}">
                            <span class="input-addon">{{ __('sec') }}</span>
                        </div>
                        @error('interval_seconds') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="timeout_seconds">{{ __('Timeout') }}</label>
                        <div class="flex gap-2">
                            <input type="number" id="timeout_seconds" @class(['input ltr', 'input-invalid' => $errors->has('timeout_seconds')]) wire:model="timeout_seconds" min="1" max="60">
                            <span class="input-addon">{{ __('sec') }}</span>
                        </div>
                        @error('timeout_seconds') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    @endif
                    <div>
                        <label class="label" for="retries">{{ __('Retries before alerting') }}</label>
                        <input type="number" id="retries" @class(['input ltr', 'input-invalid' => $errors->has('retries')]) wire:model="retries" min="0" max="10">
                        @error('retries') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    @if ($usesUrl)
                        @if ($type === 'http')
                            <div>
                                <label class="label" for="method">{{ __('Method') }}</label>
                                <select id="method" class="input ltr" wire:model="method">
                                    <option value="GET">GET</option>
                                    <option value="HEAD">HEAD</option>
                                    <option value="POST">POST</option>
                                </select>
                            </div>
                        @endif
                        <div>
                            <label class="label" for="accepted_status_codes">{{ __('Accepted status codes') }}</label>
                            <input type="text" id="accepted_status_codes" @class(['input ltr', 'input-invalid' => $errors->has('accepted_status_codes')]) wire:model="accepted_status_codes" placeholder="200-399">
                            @error('accepted_status_codes') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="ssl_alert_days">{{ __('SSL alert before') }}</label>
                            <div class="flex gap-2">
                                <input type="number" id="ssl_alert_days" @class(['input ltr', 'input-invalid' => $errors->has('ssl_alert_days')]) wire:model="ssl_alert_days" min="0" max="365">
                                <span class="input-addon">{{ __('days') }}</span>
                            </div>
                            @error('ssl_alert_days') <p class="error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    @if (! $isPush)
                        <div>
                            <label class="label" for="domain_alert_days">{{ __('Domain expiry alert before') }}</label>
                            <div class="flex gap-2">
                                <input type="number" id="domain_alert_days" @class(['input ltr', 'input-invalid' => $errors->has('domain_alert_days')]) wire:model="domain_alert_days" min="0" max="365">
                                <span class="input-addon">{{ __('days') }}</span>
                            </div>
                            @error('domain_alert_days') <p class="error">{{ $message }}</p> @enderror
                            <p class="hint">{{ __('0 turns it off. IP addresses are skipped.') }}</p>
                        </div>
                    @endif
                    @if ($usesUrl)
                        <div class="sm:col-span-3">
                            <x-toggle wire:model="verify_ssl" :label="__('Verify the SSL certificate')" :hint="__('An expired or invalid certificate marks the monitor as down.')" />
                        </div>
                    @endif
                </div>
                @if ($isPush)
                    <p class="hint mt-5"><i class="bi bi-info-circle"></i> {{ __('Grace time is how late a ping may arrive before the run counts as missed. Use a little more than the longest time the job takes.') }}</p>
                @else
                    <p class="hint mt-5"><i class="bi bi-info-circle"></i> {{ __('“Retries” is how many failed checks in a row are tolerated before the monitor is marked down.') }}</p>
                @endif
            </section>
        </div>

        <div class="space-y-6">
            <section class="panel p-6">
                <h2 class="panel-title mb-4">{{ __('Alert channels') }}</h2>
                @forelse ($availableChannels as $channel)
                    <label class="mb-2 flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 transition has-checked:border-emerald-500 has-checked:bg-emerald-500/[0.05] dark:border-white/10">
                        <input type="checkbox" value="{{ $channel->id }}" wire:model="channels" class="size-4 accent-emerald-500">
                        <span class="inline-flex size-8 items-center justify-center rounded-lg {{ $channel->type->tileClass() }}"><i class="bi {{ $channel->type->icon() }}"></i></span>
                        <span class="min-w-0 flex-1 truncate text-sm font-medium">{{ $channel->name }}</span>
                        @if ($channel->is_default)
                            <span class="chip chip-muted">{{ __('Default') }}</span>
                        @endif
                    </label>
                @empty
                    <p class="mb-3 text-sm text-slate-500">{{ __('No alert channels yet.') }}</p>
                    <a href="{{ route('channels.create') }}" class="btn btn-ghost btn-sm"><i class="bi bi-plus-lg"></i> {{ __('Add a channel') }}</a>
                @endforelse
                @if ($availableChannels->isNotEmpty())
                    <p class="hint">{{ __('If none are selected, alerts go to the default channels.') }}</p>
                @endif
            </section>

            <section class="panel space-y-5 p-6 lg:sticky lg:top-6">
                <x-toggle wire:model="is_active" :label="__('Monitoring enabled')" />
                <button type="submit" class="btn btn-primary w-full py-3" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save"><i class="bi bi-check2-circle"></i> {{ __('Save') }}</span>
                    <i wire:loading wire:target="save" class="bi bi-arrow-repeat animate-spin"></i>
                </button>
                <a href="{{ $monitor ? route('monitors.show', $monitor) : route('monitors.index') }}" class="btn w-full text-slate-500 hover:text-slate-800 dark:hover:text-white">{{ __('Cancel') }}</a>
            </section>
        </div>
    </form>
</div>
