@php
    use App\Enums\MonitorStatus;

    $down = $counts[MonitorStatus::Down->value] ?? 0;
    $up = $counts[MonitorStatus::Up->value] ?? 0;
    $paused = ($counts[MonitorStatus::Paused->value] ?? 0) + ($counts[MonitorStatus::Pending->value] ?? 0);

    $filters = [
        '' => [__('All'), $total],
        'up' => [__('Up'), $up],
        'down' => [__('Down'), $down],
        'paused' => [__('Paused'), $counts[MonitorStatus::Paused->value] ?? 0],
    ];
@endphp

<div wire:poll.{{ $this->pollSeconds() }}s>
    {{-- Header --}}
    <div class="mb-8 flex flex-wrap items-end gap-4">
        <div class="me-auto">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">{{ __('Monitors') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                @if ($total === 0)
                    {{ __('Start by adding the first service you want to watch.') }}
                @elseif ($down > 0)
                    <span class="font-semibold text-rose-600 dark:text-rose-400">{{ trans_choice('{1} :count service is down|[2,*] :count services are down', $down) }}</span>
                    {{ __('out of :total.', ['total' => $total]) }}
                @else
                    {{ trans_choice('{1} All good — your monitor is up.|[2,*] All good — all :count monitors are up.', $total) }}
                @endif
            </p>
        </div>
        <a href="{{ route('monitors.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> {{ __('New monitor') }}
        </a>
    </div>

    {{-- Overview --}}
    <div class="mb-8 grid gap-4 lg:grid-cols-3">
        <div class="panel relative overflow-hidden p-6">
            <div aria-hidden="true" @class([
                'pointer-events-none absolute -top-24 -end-24 size-64 rounded-full blur-3xl',
                'bg-rose-500/15' => $down > 0,
                'bg-emerald-500/15' => $down === 0,
            ])></div>
            <div class="relative flex items-center gap-6">
                <x-donut :segments="[
                    ['value' => $up, 'color' => '#10b981'],
                    ['value' => $down, 'color' => '#f43f5e'],
                    ['value' => $paused, 'color' => '#f59e0b'],
                ]">
                    <x-uptime :value="$stats['uptime']" class="text-2xl font-bold" />
                    <span class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ __('24h uptime') }}</span>
                </x-donut>
                <ul class="space-y-3 text-sm">
                    <li class="flex items-center gap-2.5"><span class="size-2.5 rounded-full bg-emerald-500"></span> {{ __('Up') }} <b class="ms-auto ps-6 tabular-nums text-slate-900 dark:text-white">{{ $up }}</b></li>
                    <li class="flex items-center gap-2.5"><span class="size-2.5 rounded-full bg-rose-500"></span> {{ __('Down') }} <b class="ms-auto ps-6 tabular-nums text-slate-900 dark:text-white">{{ $down }}</b></li>
                    <li class="flex items-center gap-2.5"><span class="size-2.5 rounded-full bg-amber-500"></span> {{ __('Paused') }} <b class="ms-auto ps-6 tabular-nums text-slate-900 dark:text-white">{{ $paused }}</b></li>
                </ul>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 lg:col-span-2">
            @foreach ([
                ['label' => __('Avg. response time'), 'value' => $stats['avg_ms'] !== null ? $stats['avg_ms'].'ms' : '—', 'icon' => 'bi-lightning-charge', 'tile' => 'from-sky-500/20 to-sky-500/5 text-sky-600 dark:text-sky-400'],
                ['label' => __('Open incidents'), 'value' => $stats['incidents'], 'icon' => 'bi-exclamation-triangle', 'tile' => $stats['incidents'] ? 'from-rose-500/20 to-rose-500/5 text-rose-600 dark:text-rose-400' : 'from-slate-500/15 to-slate-500/5 text-slate-500'],
                ['label' => __('Checks in the last 24h'), 'value' => number_format($stats['checks']), 'icon' => 'bi-activity', 'tile' => 'from-emerald-500/20 to-emerald-500/5 text-emerald-600 dark:text-emerald-400'],
                ['label' => __('SSL certificates expiring soon'), 'value' => $stats['ssl_soon'], 'icon' => 'bi-shield-lock', 'tile' => $stats['ssl_soon'] ? 'from-amber-500/20 to-amber-500/5 text-amber-600 dark:text-amber-400' : 'from-violet-500/20 to-violet-500/5 text-violet-600 dark:text-violet-400'],
            ] as $card)
                <div class="panel flex items-center gap-3 p-4 sm:gap-4 sm:p-5">
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br text-lg sm:size-12 sm:text-xl {{ $card['tile'] }}">
                        <i class="bi {{ $card['icon'] }}"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="text-2xl font-bold tabular-nums text-slate-900 dark:text-white"><span class="ltr">{{ $card['value'] }}</span></div>
                        <div class="text-xs leading-snug text-slate-500 dark:text-slate-400">{{ $card['label'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Toolbar --}}
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 dark:border-white/[0.07] dark:bg-white/[0.03]">
            @foreach ($filters as $value => [$label, $count])
                <button type="button" wire:click="setStatus('{{ $value }}')" @class([
                    'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition',
                    'bg-slate-900 text-white shadow dark:bg-white dark:text-slate-900' => $status === $value,
                    'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' => $status !== $value,
                ])>
                    {{ $label }}
                    <span @class(['rounded-md px-1.5 tabular-nums', 'bg-white/20 dark:bg-slate-900/10' => $status === $value, 'bg-slate-100 dark:bg-white/[0.06]' => $status !== $value])>{{ $count }}</span>
                </button>
            @endforeach
        </div>

        <div class="relative ms-auto w-full sm:w-72">
            <i class="bi bi-search pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-sm text-slate-400"></i>
            <input type="search" class="input ps-10" placeholder="{{ __('Search by name or URL…') }}" wire:model.live.debounce.300ms="search">
        </div>
    </div>

    {{-- Monitors --}}
    @if ($monitors->isEmpty())
        <div class="panel flex flex-col items-center px-6 py-16 text-center">
            <span class="mb-4 inline-flex size-16 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500/20 to-teal-500/5 text-3xl text-emerald-600 dark:text-emerald-400">
                <i class="bi {{ $search !== '' || $status !== '' ? 'bi-search' : 'bi-broadcast' }}"></i>
            </span>
            @if ($search !== '' || $status !== '')
                <p class="font-semibold text-slate-900 dark:text-white">{{ __('No results') }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ __('Try another search or change the filter.') }}</p>
            @else
                <p class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('No monitors yet') }}</p>
                <p class="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">{{ __('Add a website, API or server. Pingfox checks it every minute and tells you the moment it goes down.') }}</p>
                <a href="{{ route('monitors.create') }}" class="btn btn-primary mt-6"><i class="bi bi-plus-lg"></i> {{ __('Add your first monitor') }}</a>
            @endif
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($monitors as $monitor)
                @php
                    $beats = $monitor->heartbeats->reverse()->values();
                    $isDown = $monitor->status === MonitorStatus::Down;
                    $inMaintenance = $monitor->inMaintenance($maintenance);
                @endphp
                <div wire:key="monitor-{{ $monitor->id }}" @class([
                    'panel group relative flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-slate-900/5 dark:hover:border-white/[0.12]',
                    '!border-rose-500/40 bg-gradient-to-b from-rose-500/[0.06] to-transparent shadow-lg shadow-rose-500/10 dark:!border-rose-500/40' => $isDown,
                    'opacity-70' => ! $monitor->is_active,
                ])>
                    <div class="flex items-start gap-3 p-5 pb-3">
                        <x-status-dot :status="$monitor->status" class="mt-2" />
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('monitors.show', $monitor) }}" class="block truncate font-semibold text-slate-900 after:absolute after:inset-0 dark:text-white">
                                {{ $monitor->name }}
                            </a>
                            @if ($inMaintenance)
                                <span class="chip mt-1 bg-amber-500/10 text-amber-700 dark:text-amber-300"><i class="bi bi-cone-striped"></i> {{ __('In maintenance') }}</span>
                            @endif
                            <div class="mt-0.5 flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                                <i class="bi {{ $monitor->type->icon() }}"></i>
                                <span class="ltr truncate">{{ $monitor->target }}</span>
                            </div>
                        </div>

                        <div class="relative z-10" x-data="{ open: false }" @click.outside="open = false" wire:ignore.self>
                            <button type="button" class="inline-flex size-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/[0.06] dark:hover:text-white"
                                    @click="open = !open" aria-label="{{ __('Actions') }}">
                                <i class="bi bi-three-dots"></i>
                            </button>
                            <div class="menu" x-show="open" x-cloak x-transition @click="open = false">
                                @if ($monitor->is_active && ! $monitor->isPush())
                                    <button type="button" class="menu-item" wire:click="checkNow({{ $monitor->id }})"><i class="bi bi-lightning-charge text-amber-500"></i> {{ __('Check now') }}</button>
                                @endif
                                <button type="button" class="menu-item" wire:click="toggle({{ $monitor->id }})">
                                    @if ($monitor->is_active)
                                        <i class="bi bi-pause-circle text-slate-400"></i> {{ __('Pause') }}
                                    @else
                                        <i class="bi bi-play-circle text-emerald-500"></i> {{ __('Resume') }}
                                    @endif
                                </button>
                                <a href="{{ route('monitors.edit', $monitor) }}" class="menu-item"><i class="bi bi-pencil text-slate-400"></i> {{ __('Edit') }}</a>
                            </div>
                        </div>
                    </div>

                    <div class="px-5">
                        <x-sparkline :values="$beats->map(fn ($b) => $b->is_up ? $b->response_time_ms : null)->all()"
                                     :color="$monitor->status->hex()" :height="44" />
                    </div>

                    <div class="beats mt-3 px-5" title="{{ __('Last 30 checks') }}">
                        @for ($i = $beats->count(); $i < 30; $i++)
                            <span class="beat"></span>
                        @endfor
                        @foreach ($beats as $beat)
                            <span class="beat {{ $beat->is_up ? 'beat-up' : 'beat-down' }}"
                                  title="{{ $beat->checked_at->format('H:i:s') }} — {{ $beat->is_up ? $beat->response_time_ms.'ms' : $beat->message }}"></span>
                        @endforeach
                    </div>

                    <div class="mt-4 grid grid-cols-3 divide-x divide-slate-100 border-t border-slate-100 text-center dark:divide-white/[0.06] dark:border-white/[0.06]">
                        <div class="px-2 py-3">
                            <x-uptime :value="$monitor->uptimeFromCounts()" class="text-sm" />
                            <div class="mt-0.5 text-[11px] text-slate-500">{{ __('Uptime') }}</div>
                        </div>
                        <div class="px-2 py-3">
                            <div class="text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                                <span class="ltr">{{ $monitor->last_response_time_ms !== null && ! $isDown ? $monitor->last_response_time_ms.'ms' : '—' }}</span>
                            </div>
                            <div class="mt-0.5 text-[11px] text-slate-500">{{ __('Response') }}</div>
                        </div>
                        <div class="px-2 py-3">
                            <div class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                {{ $monitor->last_checked_at?->diffForHumans(short: true) ?? '—' }}
                            </div>
                            <div class="mt-0.5 text-[11px] text-slate-500">{{ __('Last check') }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
