@php
    use App\Enums\MonitorStatus;

    $problems = $attention->count();
    $errors = $attention->where('level', 'error')->count();

    $cards = [
        [
            'label' => __('Monitors'),
            'icon' => 'bi-broadcast',
            'url' => route('monitors.index'),
            'data' => $summary['monitors'],
            'note' => __(':up of :total up', ['up' => $summary['monitors']['up'], 'total' => $summary['monitors']['total']]),
        ],
        [
            'label' => __('Servers'),
            'icon' => 'bi-hdd-rack',
            'url' => route('servers.index'),
            'data' => $summary['servers'],
            'note' => __(':up of :total online', ['up' => $summary['servers']['up'], 'total' => $summary['servers']['total']]),
        ],
        [
            'label' => __('Sites'),
            'icon' => 'bi-graph-up-arrow',
            'url' => route('sites.index'),
            'data' => $summary['sites'],
            'note' => __(':up of :total sending data', ['up' => $summary['sites']['up'], 'total' => $summary['sites']['total']]),
        ],
    ];

    $levelDot = [
        'error' => 'bg-rose-500',
        'warning' => 'bg-amber-500',
        'success' => 'bg-emerald-500',
        'info' => 'bg-sky-500',
    ];
@endphp

<div wire:poll.{{ $this->pollSeconds() }}s>
    {{-- Header --}}
    <div class="mb-8 flex flex-wrap items-end gap-4">
        <div class="me-auto">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">{{ __('Dashboard') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                @if ($empty)
                    {{ __('Everything you watch, in one place.') }}
                @elseif ($problems > 0)
                    <span @class(['font-semibold', 'text-rose-600 dark:text-rose-400' => $errors > 0, 'text-amber-600 dark:text-amber-400' => $errors === 0])>
                        {{ trans_choice('{1} :count thing needs your attention|[2,*] :count things need your attention', $problems) }}
                    </span>
                @else
                    {{ __('All systems operational.') }}
                @endif
            </p>
        </div>

        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" class="btn btn-primary" @click="open = !open">
                <i class="bi bi-plus-lg"></i> {{ __('Add') }} <i class="bi bi-chevron-down text-xs"></i>
            </button>
            <div class="menu" x-show="open" x-cloak x-transition @click="open = false">
                <a href="{{ route('monitors.create') }}" class="menu-item"><i class="bi bi-broadcast text-emerald-500"></i> {{ __('Monitor') }}</a>
                <a href="{{ route('servers.create') }}" class="menu-item"><i class="bi bi-hdd-rack text-sky-500"></i> {{ __('Server') }}</a>
                <a href="{{ route('sites.create') }}" class="menu-item"><i class="bi bi-graph-up-arrow text-violet-500"></i> {{ __('Site') }}</a>
            </div>
        </div>
    </div>

    @if ($empty)
        {{-- First run --}}
        <div class="grid gap-4 md:grid-cols-3">
            @foreach ([
                ['icon' => 'bi-broadcast', 'title' => __('Watch a website or API'), 'text' => __('Pingfox checks it every minute and tells you the moment it goes down.'), 'url' => route('monitors.create'), 'button' => __('Add monitor'), 'tile' => 'from-emerald-500/20 to-emerald-500/5 text-emerald-600 dark:text-emerald-400'],
                ['icon' => 'bi-hdd-rack', 'title' => __('Watch a server'), 'text' => __('A small agent reports CPU, memory, disk and network every minute.'), 'url' => route('servers.create'), 'button' => __('Add server'), 'tile' => 'from-sky-500/20 to-sky-500/5 text-sky-600 dark:text-sky-400'],
                ['icon' => 'bi-graph-up-arrow', 'title' => __('Follow a site\'s numbers'), 'text' => __('Users, orders, payments… any number your app sends, live and with history.'), 'url' => route('sites.create'), 'button' => __('Add site'), 'tile' => 'from-violet-500/20 to-violet-500/5 text-violet-600 dark:text-violet-400'],
            ] as $step)
                <div class="panel flex flex-col p-6">
                    <span class="mb-4 inline-flex size-12 items-center justify-center rounded-2xl bg-gradient-to-br text-xl {{ $step['tile'] }}"><i class="bi {{ $step['icon'] }}"></i></span>
                    <p class="font-semibold text-slate-900 dark:text-white">{{ $step['title'] }}</p>
                    <p class="mt-1 flex-1 text-sm text-slate-500 dark:text-slate-400">{{ $step['text'] }}</p>
                    <a href="{{ $step['url'] }}" class="btn btn-ghost mt-5 self-start"><i class="bi bi-plus-lg"></i> {{ $step['button'] }}</a>
                </div>
            @endforeach
        </div>
    @else
        @foreach ($maintenance as $window)
            <a href="{{ route('maintenance.index') }}" class="mb-4 flex items-center gap-3 rounded-2xl border border-amber-500/30 bg-amber-500/[0.07] px-5 py-3.5 text-sm transition hover:bg-amber-500/[0.1]">
                <i class="bi bi-cone-striped text-lg text-amber-500"></i>
                <span class="min-w-0 flex-1">
                    <span class="font-semibold text-amber-800 dark:text-amber-300" dir="auto">{{ __('Maintenance in progress: :title', ['title' => $window->title]) }}</span>
                    <span class="text-amber-700/80 dark:text-amber-300/70">· {{ __('until :time', ['time' => $window->ends_at->format('H:i')]) }}</span>
                </span>
                <i class="bi bi-chevron-right text-xs text-amber-500 rtl:rotate-180"></i>
            </a>
        @endforeach

        {{-- Summary --}}
        <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ($cards as $card)
                @php $d = $card['data']; @endphp
                <a href="{{ $card['url'] }}" @class([
                    'panel group relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-slate-900/5 dark:hover:border-white/[0.12]',
                    '!border-rose-500/40 bg-gradient-to-b from-rose-500/[0.06] to-transparent' => $d['down'] > 0,
                ])>
                    <div class="flex items-center gap-2 text-sm font-medium text-slate-500 dark:text-slate-400">
                        <i class="bi {{ $card['icon'] }}"></i> {{ $card['label'] }}
                        <i class="bi bi-arrow-right ms-auto opacity-0 transition group-hover:opacity-100 rtl:rotate-180"></i>
                    </div>
                    <div class="mt-3 flex items-baseline gap-2">
                        <span class="ltr text-3xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $d['total'] }}</span>
                        @if ($d['down'] > 0)
                            <span class="chip bg-rose-500/10 text-rose-700 dark:text-rose-300"><span class="size-1.5 rounded-full bg-rose-500"></span> {{ __(':count down', ['count' => $d['down']]) }}</span>
                        @endif
                    </div>
                    <div class="mt-3 flex h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-white/[0.06]">
                        @if ($d['total'] > 0)
                            <div class="bg-emerald-500" style="width: {{ $d['up'] / $d['total'] * 100 }}%"></div>
                            <div class="bg-rose-500" style="width: {{ $d['down'] / $d['total'] * 100 }}%"></div>
                            <div class="bg-slate-300 dark:bg-white/15" style="width: {{ $d['other'] / $d['total'] * 100 }}%"></div>
                        @endif
                    </div>
                    <div class="mt-2 text-xs text-slate-500 dark:text-slate-400">{{ $d['total'] > 0 ? $card['note'] : __('None yet') }}</div>
                </a>
            @endforeach

            <a href="{{ route('monitors.index') }}" class="panel group p-5 transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-slate-900/5 dark:hover:border-white/[0.12]">
                <div class="flex items-center gap-2 text-sm font-medium text-slate-500 dark:text-slate-400">
                    <i class="bi bi-activity"></i> {{ __('24h uptime') }}
                </div>
                <div class="mt-3 text-3xl font-bold">
                    <x-uptime :value="$summary['uptime']" />
                </div>
                <div class="mt-5 flex flex-wrap gap-x-3 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                    <span><i class="bi bi-lightning-charge"></i> <span class="ltr">{{ $summary['avg_ms'] !== null ? $summary['avg_ms'].'ms' : '—' }}</span></span>
                    <span @class(['text-rose-600 dark:text-rose-400' => $summary['incidents'] > 0])>
                        <i class="bi bi-exclamation-triangle"></i> {{ trans_choice('{0} No open incidents|{1} :count open incident|[2,*] :count open incidents', $summary['incidents']) }}
                    </span>
                </div>
            </a>
        </div>

        {{-- Attention + activity --}}
        <div class="mb-6 grid gap-6 lg:grid-cols-3">
            <div class="panel lg:col-span-2">
                <div class="panel-header">
                    <i @class(['bi', 'bi-exclamation-octagon text-rose-500' => $errors > 0, 'bi-exclamation-triangle text-amber-500' => $errors === 0 && $problems > 0, 'bi-check2-circle text-emerald-500' => $problems === 0])></i>
                    <h2 class="panel-title">{{ __('Needs attention') }}</h2>
                    @if ($problems > 0)
                        <span class="chip chip-muted ms-auto tabular-nums">{{ $problems }}</span>
                    @endif
                </div>

                @if ($problems === 0)
                    <div class="flex items-center gap-4 p-6">
                        <span class="relative inline-flex size-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500/20 to-emerald-500/5 text-2xl text-emerald-600 dark:text-emerald-400">
                            <i class="bi bi-shield-check"></i>
                        </span>
                        <div>
                            <p class="font-semibold text-slate-900 dark:text-white">{{ __('All systems operational') }}</p>
                            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">{{ __('Nothing is down and nothing is over its limit. Pingfox will tell you the moment that changes.') }}</p>
                        </div>
                    </div>
                @else
                    <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @foreach ($attention->take(8) as $item)
                            <li>
                                <a href="{{ $item['url'] }}" class="flex items-start gap-3 px-5 py-3.5 transition hover:bg-slate-50 dark:hover:bg-white/[0.03]">
                                    <span @class([
                                        'mt-0.5 inline-flex size-9 shrink-0 items-center justify-center rounded-xl text-base',
                                        'bg-rose-500/10 text-rose-600 dark:text-rose-400' => $item['level'] === 'error',
                                        'bg-amber-500/10 text-amber-600 dark:text-amber-400' => $item['level'] !== 'error',
                                    ])><i class="bi {{ $item['icon'] }}"></i></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-slate-900 dark:text-white" dir="auto">{{ $item['title'] }}</p>
                                        @if ($item['detail'])
                                            <p class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400" dir="auto">{{ $item['detail'] }}</p>
                                        @endif
                                    </div>
                                    @if ($item['since'])
                                        <span class="shrink-0 text-xs text-slate-400" title="{{ $item['since']->toDayDateTimeString() }}">{{ $item['since']->diffForHumans(short: true) }}</span>
                                    @endif
                                    <i class="bi bi-chevron-right mt-1 text-xs text-slate-300 rtl:rotate-180 dark:text-slate-600"></i>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    @if ($problems > 8)
                        <p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500 dark:border-white/[0.06]">{{ __('And :count more', ['count' => $problems - 8]) }}</p>
                    @endif
                @endif
            </div>

            <div class="panel">
                <div class="panel-header">
                    <i class="bi bi-clock-history text-slate-400"></i>
                    <h2 class="panel-title">{{ __('Recent activity') }}</h2>
                </div>
                @if ($activity->isEmpty())
                    <p class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('Nothing has happened yet.') }}</p>
                @else
                    <ol class="relative px-5 py-4">
                        @foreach ($activity as $row)
                            <li class="relative flex gap-3 pb-4 last:pb-0">
                                @unless ($loop->last)
                                    <span aria-hidden="true" class="absolute start-[4px] top-4 h-full w-px bg-slate-200 dark:bg-white/[0.08]"></span>
                                @endunless
                                <span class="relative mt-1.5 size-2.5 shrink-0 rounded-full ring-4 ring-white dark:ring-ink-900 {{ $levelDot[$row['level']] ?? $levelDot['info'] }}"></span>
                                <div class="min-w-0 flex-1">
                                    @if ($row['url'])
                                        <a href="{{ $row['url'] }}" class="block truncate text-sm font-medium text-slate-800 hover:text-emerald-600 dark:text-slate-200 dark:hover:text-emerald-400" dir="auto">{{ $row['title'] }}</a>
                                    @else
                                        <span class="block truncate text-sm font-medium text-slate-800 dark:text-slate-200" dir="auto">{{ $row['title'] }}</span>
                                    @endif
                                    <div class="mt-0.5 flex gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                                        <span class="shrink-0" title="{{ $row['at']->toDayDateTimeString() }}">{{ $row['at']->diffForHumans() }}</span>
                                        @if ($row['detail'])
                                            <span>·</span><span class="truncate" dir="auto">{{ $row['detail'] }}</span>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </div>

        {{-- Monitors + servers --}}
        <div class="mb-6 grid gap-6 lg:grid-cols-2">
            <div class="panel">
                <div class="panel-header">
                    <i class="bi bi-broadcast text-slate-400"></i>
                    <h2 class="panel-title">{{ __('Monitors') }}</h2>
                    <a href="{{ route('monitors.index') }}" class="ms-auto text-xs font-semibold text-emerald-600 hover:underline dark:text-emerald-400">{{ __('View all') }}</a>
                </div>
                @if ($monitors->isEmpty())
                    <div class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        {{ __('No monitors yet') }}
                        <a href="{{ route('monitors.create') }}" class="ms-1 font-semibold text-emerald-600 hover:underline dark:text-emerald-400">{{ __('Add monitor') }}</a>
                    </div>
                @else
                    <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @foreach ($monitors->take(8) as $monitor)
                            @php $beats = $monitor->heartbeats->reverse()->values(); @endphp
                            <li wire:key="dash-monitor-{{ $monitor->id }}">
                                <a href="{{ route('monitors.show', $monitor) }}" @class(['flex items-center gap-3 px-5 py-3 transition hover:bg-slate-50 dark:hover:bg-white/[0.03]', 'opacity-60' => ! $monitor->is_active])>
                                    @if ($monitor->inMaintenance($coverage))
                                        <i class="bi bi-cone-striped text-sm text-amber-500" title="{{ __('In maintenance') }}"></i>
                                    @else
                                        <x-status-dot :status="$monitor->status" />
                                    @endif
                                    <div class="w-32 min-w-0 shrink-0 sm:w-40">
                                        <div class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $monitor->name }}</div>
                                        <div class="ltr truncate text-xs text-slate-500">{{ $monitor->target }}</div>
                                    </div>
                                    <div class="beats hidden min-w-0 flex-1 sm:flex" title="{{ __('Last 30 checks') }}">
                                        @for ($i = $beats->count(); $i < 30; $i++)
                                            <span class="beat !h-5"></span>
                                        @endfor
                                        @foreach ($beats as $beat)
                                            <span class="beat !h-5 {{ $beat->is_up ? 'beat-up' : 'beat-down' }}"></span>
                                        @endforeach
                                    </div>
                                    <div class="ms-auto w-16 shrink-0 text-end text-sm">
                                        <x-uptime :value="$monitor->uptimeFromCounts()" />
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    @if ($monitors->count() > 8)
                        <a href="{{ route('monitors.index') }}" class="block border-t border-slate-100 px-5 py-3 text-xs font-semibold text-slate-500 hover:text-slate-900 dark:border-white/[0.06] dark:hover:text-white">{{ __('And :count more', ['count' => $monitors->count() - 8]) }}</a>
                    @endif
                @endif
            </div>

            <div class="panel">
                <div class="panel-header">
                    <i class="bi bi-hdd-rack text-slate-400"></i>
                    <h2 class="panel-title">{{ __('Servers') }}</h2>
                    <a href="{{ route('servers.index') }}" class="ms-auto text-xs font-semibold text-emerald-600 hover:underline dark:text-emerald-400">{{ __('View all') }}</a>
                </div>
                @if ($servers->isEmpty())
                    <div class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        {{ __('No servers yet') }}
                        <a href="{{ route('servers.create') }}" class="ms-1 font-semibold text-emerald-600 hover:underline dark:text-emerald-400">{{ __('Add server') }}</a>
                    </div>
                @else
                    <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @foreach ($servers->take(6) as $server)
                            <li wire:key="dash-server-{{ $server->id }}">
                                <a href="{{ route('servers.show', $server) }}" @class(['block px-5 py-3.5 transition hover:bg-slate-50 dark:hover:bg-white/[0.03]', 'opacity-60' => ! $server->is_active])>
                                    <div class="mb-2.5 flex items-center gap-2">
                                        <x-status-dot :status="$server->status" />
                                        <i class="bi {{ $server->osIcon() }} text-slate-400"></i>
                                        <span class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $server->name }}</span>
                                        <span class="ms-auto shrink-0 text-xs text-slate-500">
                                            {{ $server->last_seen_at ? $server->last_seen_at->diffForHumans(short: true) : __('Waiting for the agent') }}
                                        </span>
                                    </div>
                                    <div class="grid grid-cols-3 gap-3">
                                        <x-meter :label="__('CPU')" :value="$server->cpu_percent" :threshold="$server->cpu_threshold" />
                                        <x-meter :label="__('Memory')" :value="$server->ram_percent" :threshold="$server->ram_threshold" />
                                        <x-meter :label="__('Disk')" :value="$server->disk_percent" :threshold="$server->disk_threshold" />
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    @if ($servers->count() > 6)
                        <a href="{{ route('servers.index') }}" class="block border-t border-slate-100 px-5 py-3 text-xs font-semibold text-slate-500 hover:text-slate-900 dark:border-white/[0.06] dark:hover:text-white">{{ __('And :count more', ['count' => $servers->count() - 6]) }}</a>
                    @endif
                @endif
            </div>
        </div>

        {{-- Sites --}}
        <div class="panel">
            <div class="panel-header">
                <i class="bi bi-graph-up-arrow text-slate-400"></i>
                <h2 class="panel-title">{{ __('Sites') }}</h2>
                <a href="{{ route('sites.index') }}" class="ms-auto text-xs font-semibold text-emerald-600 hover:underline dark:text-emerald-400">{{ __('View all') }}</a>
            </div>
            @if ($sites->isEmpty())
                <div class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                    {{ __('No sites yet') }}
                    <a href="{{ route('sites.create') }}" class="ms-1 font-semibold text-emerald-600 hover:underline dark:text-emerald-400">{{ __('Add site') }}</a>
                </div>
            @else
                <div class="grid gap-px bg-slate-100 sm:grid-cols-2 xl:grid-cols-3 dark:bg-white/[0.06]">
                    @foreach ($sites->take(6) as $site)
                        <a href="{{ route('sites.show', $site) }}" wire:key="dash-site-{{ $site->id }}" @class(['block bg-white p-5 transition hover:bg-slate-50 dark:bg-ink-950 dark:hover:bg-white/[0.03]', 'opacity-60' => ! $site->is_active])>
                            <div class="mb-3 flex items-center gap-2">
                                <x-status-dot :status="$site->status" />
                                <span class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $site->name }}</span>
                                <span class="ms-auto shrink-0 text-xs text-slate-500">{{ $site->last_received_at?->diffForHumans(short: true) ?? __('No data yet') }}</span>
                            </div>
                            @if ($highlights[$site->id]->isEmpty())
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Connect the site to start receiving numbers.') }}</p>
                            @else
                                <div class="grid grid-cols-3 gap-2">
                                    @foreach ($highlights[$site->id] as $metric)
                                        @php $change = $metric->change(); @endphp
                                        <div class="min-w-0">
                                            <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $metric->name() }}</div>
                                            <div class="flex items-baseline gap-1">
                                                <span class="ltr truncate font-bold tabular-nums text-slate-900 dark:text-white">{{ $metric->display() }}</span>
                                                @if ($change)
                                                    <span @class(['text-[10px]', 'text-emerald-600 dark:text-emerald-400' => $change > 0, 'text-rose-600 dark:text-rose-400' => $change < 0])>{{ $change > 0 ? '▲' : '▼' }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
