@php
    use App\Enums\MonitorStatus;
    $isDown = $monitor->status === MonitorStatus::Down;
@endphp

<div wire:poll.{{ $this->pollSeconds() }}s>
    <a href="{{ route('monitors.index') }}" class="mb-5 inline-flex items-center gap-1.5 text-sm text-slate-500 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
        <i class="bi bi-arrow-left rtl:rotate-180"></i> {{ __('All monitors') }}
    </a>

    {{-- Hero --}}
    <div @class([
        'panel relative mb-6 overflow-hidden p-6 sm:p-8',
        '!border-rose-500/40' => $isDown,
    ])>
        <div aria-hidden="true" class="pointer-events-none absolute -top-32 -start-20 size-80 rounded-full blur-3xl"
             style="background: {{ $monitor->status->hex() }}22"></div>

        <div class="relative flex flex-wrap items-start gap-5">
            <span class="inline-flex size-14 shrink-0 items-center justify-center rounded-2xl text-2xl text-white shadow-lg"
                  style="background: linear-gradient(135deg, {{ $monitor->status->hex() }}, {{ $monitor->status->hex() }}bb); box-shadow: 0 10px 30px -10px {{ $monitor->status->hex() }}">
                <i class="bi {{ $monitor->type->icon() }}"></i>
            </span>

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">{{ $monitor->name }}</h1>
                    <x-status-badge :status="$monitor->status" class="text-sm" />
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-500 dark:text-slate-400">
                    @if ($monitor->usesUrl())
                        <a href="{{ $monitor->url }}" target="_blank" rel="noopener" class="ltr inline-flex max-w-full items-center gap-1 truncate hover:text-emerald-600 dark:hover:text-emerald-400">
                            {{ $monitor->target }} <i class="bi bi-box-arrow-up-right text-xs"></i>
                        </a>
                    @else
                        <span class="ltr">{{ $monitor->target }}</span>
                    @endif
                    @if ($monitor->isPush())
                        <span class="inline-flex items-center gap-1"><i class="bi bi-arrow-repeat"></i> {{ __('Runs every :period', ['period' => \Carbon\CarbonInterval::seconds($monitor->interval_seconds)->cascade()->forHumans()]) }}</span>
                        <span class="inline-flex items-center gap-1"><i class="bi bi-clock-history"></i> {{ $monitor->last_pushed_at ? __('Last ping :ago', ['ago' => $monitor->last_pushed_at->diffForHumans()]) : __('No ping yet') }}</span>
                        @if ($monitor->is_active && $monitor->next_check_at)
                            <span class="inline-flex items-center gap-1"><i class="bi bi-hourglass-split"></i> {{ __('Next ping before :time', ['time' => $monitor->next_check_at->format('H:i')]) }}</span>
                        @endif
                    @else
                        <span class="inline-flex items-center gap-1"><i class="bi bi-arrow-repeat"></i> {{ __('Every :seconds seconds', ['seconds' => $monitor->interval_seconds]) }}</span>
                        <span class="inline-flex items-center gap-1"><i class="bi bi-clock-history"></i> {{ $monitor->last_checked_at ? __('Checked :ago', ['ago' => $monitor->last_checked_at->diffForHumans()]) : __('Not checked yet') }}</span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @if ($monitor->is_active && ! $monitor->isPush())
                    <button type="button" class="btn btn-primary" wire:click="checkNow" wire:loading.attr="disabled" wire:target="checkNow">
                        <i class="bi bi-lightning-charge" wire:loading.remove wire:target="checkNow"></i>
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="checkNow"></i>
                        {{ __('Check now') }}
                    </button>
                @endif
                <button type="button" class="btn btn-ghost" wire:click="toggle">
                    @if ($monitor->is_active)
                        <i class="bi bi-pause-fill"></i> {{ __('Pause') }}
                    @else
                        <i class="bi bi-play-fill"></i> {{ __('Resume') }}
                    @endif
                </button>
                <a href="{{ route('monitors.edit', $monitor) }}" class="btn btn-ghost btn-icon" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                <button type="button" class="btn btn-danger btn-icon" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                        wire:click="delete" wire:confirm="{{ __('Delete ":name" and all its check history?', ['name' => $monitor->name]) }}">
                    <i class="bi bi-trash3"></i>
                </button>
            </div>
        </div>

        @if ($maintenance)
            <div class="relative mt-6 flex items-start gap-3 rounded-xl border border-amber-500/30 bg-amber-500/[0.07] p-4 text-sm">
                <i class="bi bi-cone-striped mt-0.5 text-amber-500"></i>
                <div>
                    <div class="font-semibold text-amber-700 dark:text-amber-300" dir="auto">{{ __('In maintenance: :title', ['title' => $maintenance->title]) }}</div>
                    <div class="mt-0.5 text-amber-700/80 dark:text-amber-300/80">{{ __('Not checked and no alerts until :time.', ['time' => $maintenance->ends_at->format('H:i')]) }}</div>
                </div>
            </div>
        @endif

        @if ($isDown && $monitor->last_message)
            <div class="relative mt-6 flex items-start gap-3 rounded-xl border border-rose-500/25 bg-rose-500/[0.07] p-4 text-sm">
                <i class="bi bi-exclamation-octagon-fill mt-0.5 text-rose-500"></i>
                <div>
                    <div class="font-semibold text-rose-700 dark:text-rose-300">
                        {{ __('Not responding for :duration', ['duration' => $monitor->status_changed_at?->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE)]) }}
                    </div>
                    <div class="mt-0.5 text-rose-700/80 dark:text-rose-300/80">{{ $monitor->last_message }}</div>
                </div>
            </div>
        @endif

        {{-- Timeline: last 90 checks --}}
        <div class="relative mt-6">
            <div class="beats">
                @for ($i = $timeline->count(); $i < 90; $i++)
                    <span class="beat !h-9"></span>
                @endfor
                @foreach ($timeline as $beat)
                    <span wire:key="tl-{{ $beat->id }}" class="beat !h-9 {{ $beat->is_up ? 'beat-up' : 'beat-down' }} {{ $loop->last ? 'animate-beat-in origin-bottom' : '' }}"
                          title="{{ $beat->checked_at->format('Y-m-d H:i:s') }} — {{ $beat->is_up ? $beat->response_time_ms.'ms' : $beat->message }}"></span>
                @endforeach
            </div>
            <div class="ltr mt-2 flex justify-between text-[11px] text-slate-400"><span>{{ __('Older') }}</span><span>{{ __('Last 90 checks') }}</span><span>{{ __('Now') }}</span></div>
        </div>
    </div>

    @if ($push)
        {{-- Push URL for cron job monitors --}}
        <div class="panel mb-6" wire:key="push-{{ substr($monitor->push_token, 0, 8) }}"
             x-data="{
                tab: 'cron',
                copied: null,
                snippets: @js($push),
                async copy(which) { try { await navigator.clipboard.writeText(this.snippets[which]); this.copied = which; setTimeout(() => this.copied = null, 1500) } catch (e) {} },
             }">
            <div class="panel-header">
                <i class="bi bi-link-45deg text-slate-400"></i>
                <h2 class="panel-title me-auto">{{ __('Push URL') }}</h2>
                <button type="button" class="btn btn-ghost btn-sm" wire:click="regeneratePushToken"
                        wire:confirm="{{ __('Create a new push URL? The old one stops working right away.') }}">
                    <i class="bi bi-arrow-repeat"></i> {{ __('New URL') }}
                </button>
            </div>
            <div class="space-y-5 p-5">
                <p class="text-sm text-slate-600 dark:text-slate-300">{{ __('Call this URL at the end of every run of your job (GET or POST). Add ?status=down to report a failed run, and &msg=… to add a note.') }}</p>
                <div class="relative">
                    <pre class="ltr overflow-x-auto rounded-xl bg-slate-900 p-4 pe-12 text-sm text-emerald-300 dark:bg-black/40">{{ $push['url'] }}</pre>
                    <button type="button" class="absolute end-2 top-2 inline-flex size-8 items-center justify-center rounded-lg text-slate-400 hover:bg-white/10 hover:text-white" @click="copy('url')" aria-label="{{ __('Copy') }}">
                        <i class="bi" :class="copied === 'url' ? 'bi-check2 text-emerald-400' : 'bi-copy'"></i>
                    </button>
                </div>

                <div class="inline-flex rounded-lg bg-slate-100 p-0.5 dark:bg-white/[0.05]">
                    @foreach (['cron' => ['bi-terminal', 'crontab'], 'laravel' => ['bi-calendar2-check', 'Laravel'], 'powershell' => ['bi-windows', 'PowerShell']] as $key => [$icon, $label])
                        <button type="button" @click="tab = '{{ $key }}'" class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
                                :class="tab === '{{ $key }}' ? 'bg-white text-slate-900 shadow-sm dark:bg-white/15 dark:text-white' : 'text-slate-500 dark:text-slate-400'">
                            <i class="bi {{ $icon }}"></i> {{ $label }}
                        </button>
                    @endforeach
                </div>
                @foreach (['cron', 'laravel', 'powershell'] as $key)
                    <div x-show="tab === '{{ $key }}'" @if ($key !== 'cron') x-cloak @endif class="relative">
                        <pre class="ltr overflow-x-auto rounded-xl bg-slate-900 p-4 pe-12 text-xs leading-relaxed text-emerald-300 dark:bg-black/40" x-text="snippets['{{ $key }}']"></pre>
                        <button type="button" class="absolute end-2 top-2 inline-flex size-8 items-center justify-center rounded-lg text-slate-400 hover:bg-white/10 hover:text-white" @click="copy('{{ $key }}')" aria-label="{{ __('Copy') }}">
                            <i class="bi" :class="copied === '{{ $key }}' ? 'bi-check2 text-emerald-400' : 'bi-copy'"></i>
                        </button>
                    </div>
                @endforeach

                <p class="flex items-center gap-2 border-t border-slate-100 pt-4 text-xs text-slate-500 dark:border-white/[0.06] dark:text-slate-400">
                    <i class="bi bi-shield-lock"></i>
                    {{ __('Anyone with this URL can mark the monitor up or down. Keep it private.') }}
                </p>
            </div>
        </div>
    @endif

    {{-- Stats --}}
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <div class="panel p-5">
            <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Current response time') }}</div>
            <div class="mt-2 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                <span class="ltr">{{ $monitor->last_response_time_ms !== null && ! $isDown ? $monitor->last_response_time_ms : '—' }}<span class="text-sm font-medium text-slate-400">{{ $monitor->last_response_time_ms !== null && ! $isDown ? 'ms' : '' }}</span></span>
            </div>
        </div>
        @foreach ($uptime as $label => $value)
            <div class="panel p-5">
                <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Uptime') }} · {{ $label }}</div>
                <div class="mt-2 text-2xl"><x-uptime :value="$value" class="font-bold" /></div>
            </div>
        @endforeach
        <div class="panel p-5">
            <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('SSL certificate') }}</div>
            @php $sslDays = $monitor->sslDaysLeft(); @endphp
            @if (! $monitor->isHttps() || $sslDays === null)
                <div class="mt-2 text-2xl font-bold text-slate-300 dark:text-slate-600">—</div>
            @else
                <div @class([
                    'mt-2 text-2xl font-bold',
                    'text-rose-600 dark:text-rose-400' => $sslDays <= $monitor->ssl_alert_days,
                    'text-emerald-600 dark:text-emerald-400' => $sslDays > $monitor->ssl_alert_days,
                ])>{{ $sslDays < 0 ? __('Expired') : trans_choice('{1} :count day|[2,*] :count days', $sslDays) }}</div>
                <div class="mt-0.5 text-[11px] text-slate-400"><span class="ltr">{{ $monitor->ssl_expires_at->format('Y-m-d') }}</span></div>
            @endif
        </div>
        <div class="panel p-5">
            <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Domain') }}</div>
            @php $domainDays = $monitor->domainDaysLeft(); @endphp
            @if ($domainDays === null || ! $monitor->domainHost())
                <div class="mt-2 text-2xl font-bold text-slate-300 dark:text-slate-600">—</div>
                <div class="mt-0.5 text-[11px] text-slate-400">
                    {{ match (true) {
                        $monitor->isPush() || ! $monitor->domainHost() => __('Not a public domain'),
                        $monitor->domain_alert_days <= 0 => __('Check turned off'),
                        (bool) $monitor->domain_checked_at => __('Registry does not share it'),
                        default => __('Checked after the next check'),
                    } }}
                </div>
            @else
                <div @class([
                    'mt-2 text-2xl font-bold',
                    'text-rose-600 dark:text-rose-400' => $domainDays <= $monitor->domain_alert_days,
                    'text-emerald-600 dark:text-emerald-400' => $domainDays > $monitor->domain_alert_days,
                ])>{{ $domainDays < 0 ? __('Expired') : trans_choice('{1} :count day|[2,*] :count days', $domainDays) }}</div>
                <div class="mt-0.5 truncate text-[11px] text-slate-400" title="{{ $monitor->domain_name }}"><span class="ltr">{{ $monitor->domain_name }} · {{ $monitor->domain_expires_at->format('Y-m-d') }}</span></div>
            @endif
        </div>
    </div>

    {{-- Chart --}}
    <div class="panel mb-6">
        <div class="panel-header">
            <h2 class="panel-title me-auto">{{ __('Response time') }}</h2>
            <div class="inline-flex rounded-lg bg-slate-100 p-0.5 dark:bg-white/[0.05]">
                @foreach ($ranges as $key => $item)
                    <button type="button" wire:click="setRange('{{ $key }}')" @class([
                        'rounded-md px-3 py-1 text-xs font-semibold transition',
                        'bg-white text-slate-900 shadow-sm dark:bg-white/15 dark:text-white' => $range === $key,
                        'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white' => $range !== $key,
                    ])>{{ __($item['label']) }}</button>
                @endforeach
            </div>
        </div>
        <div class="p-5">
            <div wire:ignore x-data="responseChart(@js($chart))" @chart-data.window="update($event.detail.chart)" class="relative h-72 w-full min-w-0">
                <canvas x-ref="canvas"></canvas>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Incidents --}}
        <div class="panel lg:col-span-2">
            <div class="panel-header"><h2 class="panel-title">{{ __('Incidents') }}</h2></div>
            @if ($incidents->isEmpty())
                <div class="flex flex-col items-center px-6 py-12 text-center">
                    <span class="mb-3 inline-flex size-12 items-center justify-center rounded-2xl bg-emerald-500/10 text-xl text-emerald-500"><i class="bi bi-shield-check"></i></span>
                    <p class="text-sm font-medium text-slate-700 dark:text-slate-300">{{ __('No downtime recorded') }}</p>
                </div>
            @else
                <ol class="relative space-y-5 p-5 before:absolute before:inset-y-6 before:start-[27px] before:w-px before:bg-slate-200 dark:before:bg-white/10">
                    @foreach ($incidents as $incident)
                        <li class="relative flex gap-4">
                            <span @class([
                                'relative z-10 mt-1 inline-flex size-3 shrink-0 rounded-full ring-4 ring-white dark:ring-ink-950',
                                'bg-rose-500' => $incident->isOpen(),
                                'bg-emerald-500' => ! $incident->isOpen(),
                            ])></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-slate-900 dark:text-white">
                                        {{ $incident->isOpen() ? __('Ongoing outage') : __('Down for :duration', ['duration' => $incident->duration_label]) }}
                                    </span>
                                    @if ($incident->isOpen())
                                        <span class="chip bg-rose-500/10 text-rose-600 dark:text-rose-400">{{ __('Now') }}</span>
                                    @endif
                                </div>
                                <div class="mt-0.5 text-xs text-slate-500"><span class="ltr">{{ $incident->started_at->format('Y-m-d H:i') }}</span></div>
                                @if ($incident->reason)
                                    <div class="mt-1.5 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600 dark:bg-white/[0.03] dark:text-slate-400">{{ $incident->reason }}</div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>

        {{-- Checks --}}
        <div class="panel overflow-hidden lg:col-span-3">
            <div class="panel-header"><h2 class="panel-title">{{ __('Check history') }}</h2></div>
            <div class="overflow-x-auto">
                <table class="table-clean">
                    <thead>
                        <tr>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Time') }}</th>
                            <th>{{ __('Response') }}</th>
                            <th>{{ __('Message') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($heartbeats as $beat)
                            <tr wire:key="beat-{{ $beat->id }}">
                                <td>
                                    @if ($beat->is_up)
                                        <span class="chip bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"><i class="bi bi-check2"></i> {{ __('OK') }}</span>
                                    @else
                                        <span class="chip bg-rose-500/10 text-rose-600 dark:text-rose-400"><i class="bi bi-x"></i> {{ __('Failed') }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap tabular-nums text-slate-500"><span class="ltr">{{ $beat->checked_at->format('m-d H:i:s') }}</span></td>
                                <td class="tabular-nums"><span class="ltr">{{ $beat->response_time_ms !== null ? $beat->response_time_ms.'ms' : '—' }}</span></td>
                                <td class="max-w-[260px] truncate text-slate-500 dark:text-slate-400" title="{{ $beat->message }}">{{ $beat->message ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-10 text-center text-slate-400">{{ __('No checks yet') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($heartbeats->hasPages())
                <div class="border-t border-slate-100 px-5 py-3 dark:border-white/[0.06]">{{ $heartbeats->links('components.pagination') }}</div>
            @endif
        </div>
    </div>
</div>
