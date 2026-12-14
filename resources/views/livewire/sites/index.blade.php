@php use App\Enums\MonitorStatus; @endphp

<div wire:poll.{{ $this->pollSeconds() }}s>
    <div class="mb-8 flex flex-wrap items-end gap-4">
        <div class="me-auto">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">{{ __('Sites') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                @if ($down > 0)
                    <span class="font-semibold text-rose-600 dark:text-rose-400">{{ trans_choice('{1} :count site stopped sending data|[2,*] :count sites stopped sending data', $down) }}</span>
                @else
                    {{ __('Users, orders, payments… the live numbers of all your sites in one place.') }}
                @endif
            </p>
        </div>
        <a href="{{ route('sites.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('Add site') }}</a>
    </div>

    @if ($sites->isEmpty())
        <div class="panel flex flex-col items-center px-6 py-16 text-center">
            <span class="mb-4 inline-flex size-16 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500/20 to-sky-500/10 text-3xl text-emerald-600 dark:text-emerald-400"><i class="bi bi-graph-up-arrow"></i></span>
            <p class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('No sites yet') }}</p>
            <p class="mt-1 max-w-md text-sm text-slate-500 dark:text-slate-400">{{ __('Connect a website or app and follow any number it has (new users, orders, revenue, failed payments) live, with history and alerts.') }}</p>
            <a href="{{ route('sites.create') }}" class="btn btn-primary mt-6"><i class="bi bi-plus-lg"></i> {{ __('Add your first site') }}</a>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($sites as $site)
                <a href="{{ route('sites.show', $site) }}" wire:key="site-{{ $site->id }}" @class([
                    'panel group flex flex-col p-5 transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-slate-900/5 dark:hover:border-white/[0.12]',
                    '!border-rose-500/40 bg-gradient-to-b from-rose-500/[0.06] to-transparent shadow-lg shadow-rose-500/10' => $site->status === MonitorStatus::Down,
                    'opacity-70' => ! $site->is_active,
                ])>
                    <div class="mb-4 flex items-start gap-3">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-lg text-slate-600 dark:bg-white/[0.06] dark:text-slate-300">
                            <i class="bi bi-window-stack"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <x-status-dot :status="$site->status" />
                                <span class="truncate font-semibold text-slate-900 dark:text-white">{{ $site->name }}</span>
                            </div>
                            <div class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">
                                <span class="ltr">{{ $site->host() ?? ($site->pulls() ? __('Pulled from a URL') : __('Pushes to Pingfox')) }}</span>
                            </div>
                        </div>
                        @if (($problems[$site->id] ?? 0) > 0)
                            <span class="chip bg-amber-500/10 text-amber-700 dark:text-amber-300" title="{{ __('Warnings and errors in the last 24 hours') }}">
                                <i class="bi bi-exclamation-triangle"></i> {{ $problems[$site->id] }}
                            </span>
                        @elseif ($site->status !== MonitorStatus::Up)
                            <x-status-badge :status="$site->status" />
                        @endif
                    </div>

                    @if ($highlights[$site->id]->isNotEmpty())
                        <div class="grid grid-cols-2 gap-3">
                            @foreach ($highlights[$site->id] as $metric)
                                @php $change = $metric->change(); @endphp
                                <div class="rounded-xl bg-slate-50 px-3 py-2.5 dark:bg-white/[0.03]">
                                    <div class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $metric->name() }}</div>
                                    <div class="mt-0.5 flex items-baseline gap-1.5">
                                        <span class="ltr truncate text-lg font-bold tabular-nums text-slate-900 dark:text-white">{{ $metric->display() }}</span>
                                        @if ($change)
                                            <span @class(['ltr text-xs font-semibold tabular-nums', 'text-emerald-600 dark:text-emerald-400' => $change > 0, 'text-rose-600 dark:text-rose-400' => $change < 0])>
                                                {{ $change > 0 ? '▲' : '▼' }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-500 dark:border-white/[0.06] dark:text-slate-400">
                            <i class="bi bi-clock-history"></i>
                            {{ $site->last_received_at ? __('Updated :ago', ['ago' => $site->last_received_at->diffForHumans()]) : __('No data yet') }}
                        </div>
                    @else
                        <div class="flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-500 dark:border-white/10 dark:text-slate-400">
                            <i class="bi bi-plug mb-2 text-xl text-slate-400"></i>
                            {{ $site->last_error ?: __('Connect the site to start receiving numbers.') }}
                        </div>
                    @endif
                </a>
            @endforeach
        </div>
    @endif
</div>
