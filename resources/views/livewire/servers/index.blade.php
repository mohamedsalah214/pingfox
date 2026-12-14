@php use App\Enums\MonitorStatus; use App\Models\Server; @endphp

<div wire:poll.{{ $this->pollSeconds() }}s>
    <div class="mb-8 flex flex-wrap items-end gap-4">
        <div class="me-auto">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">{{ __('Servers') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                @if ($down > 0)
                    <span class="font-semibold text-rose-600 dark:text-rose-400">{{ trans_choice('{1} :count server stopped reporting|[2,*] :count servers stopped reporting', $down) }}</span>
                @else
                    {{ __('CPU, memory, disks and network of your machines, live.') }}
                @endif
            </p>
        </div>
        <a href="{{ route('servers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('Add server') }}</a>
    </div>

    @if ($servers->isEmpty())
        <div class="panel flex flex-col items-center px-6 py-16 text-center">
            <span class="mb-4 inline-flex size-16 items-center justify-center rounded-2xl bg-gradient-to-br from-violet-500/20 to-sky-500/10 text-3xl text-violet-600 dark:text-violet-400"><i class="bi bi-hdd-rack"></i></span>
            <p class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('No servers yet') }}</p>
            <p class="mt-1 max-w-md text-sm text-slate-500 dark:text-slate-400">{{ __('Add a server, run one command on it, and Pingfox starts showing its CPU, memory, disks and network — with alerts when something runs high.') }}</p>
            <a href="{{ route('servers.create') }}" class="btn btn-primary mt-6"><i class="bi bi-plus-lg"></i> {{ __('Add your first server') }}</a>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($servers as $server)
                <a href="{{ route('servers.show', $server) }}" wire:key="server-{{ $server->id }}" @class([
                    'panel group flex flex-col p-5 transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-slate-900/5 dark:hover:border-white/[0.12]',
                    '!border-rose-500/40 bg-gradient-to-b from-rose-500/[0.06] to-transparent shadow-lg shadow-rose-500/10' => $server->status === MonitorStatus::Down,
                    'opacity-70' => ! $server->is_active,
                ])>
                    <div class="mb-4 flex items-start gap-3">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-lg text-slate-600 dark:bg-white/[0.06] dark:text-slate-300">
                            <i class="bi {{ $server->osIcon() }}"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <x-status-dot :status="$server->status" />
                                <span class="truncate font-semibold text-slate-900 dark:text-white">{{ $server->name }}</span>
                            </div>
                            <div class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">
                                {{ $server->os ?? __('Waiting for the agent…') }}
                            </div>
                        </div>
                        @unless ($server->status === MonitorStatus::Up)
                            <x-status-badge :status="$server->status" />
                        @endunless
                    </div>

                    @if ($server->hasReported())
                        <div class="space-y-3">
                            <x-meter :label="__('CPU')" icon="bi-cpu" :value="$server->cpu_percent" :threshold="$server->cpu_threshold"
                                     :detail="$server->load_avg ? __('load :load', ['load' => number_format($server->load_avg[0], 2)]) : null" />
                            <x-meter :label="__('Memory')" icon="bi-memory" :value="$server->ram_percent" :threshold="$server->ram_threshold"
                                     :detail="Server::bytes($server->ram_used).' / '.Server::bytes($server->ram_total)" />
                            <x-meter :label="__('Disk')" icon="bi-device-hdd" :value="$server->disk_percent" :threshold="$server->disk_threshold"
                                     :detail="Server::bytes($server->disk_used).' / '.Server::bytes($server->disk_total)" />
                        </div>

                        <div class="mt-5 grid grid-cols-3 gap-2 border-t border-slate-100 pt-4 text-center text-xs dark:border-white/[0.06]">
                            <div>
                                <div class="ltr font-semibold tabular-nums text-slate-900 dark:text-white">↓ {{ Server::rate($server->net_rx_bps) }}</div>
                                <div class="ltr text-slate-500">↑ {{ Server::rate($server->net_tx_bps) }}</div>
                            </div>
                            <div>
                                <div class="font-semibold text-slate-900 dark:text-white">{{ $server->humanUptime() ?? '—' }}</div>
                                <div class="text-slate-500">{{ __('Uptime') }}</div>
                            </div>
                            <div>
                                <div class="truncate font-semibold text-slate-900 dark:text-white">{{ $server->last_seen_at->diffForHumans(short: true) }}</div>
                                <div class="text-slate-500">{{ __('Last report') }}</div>
                            </div>
                        </div>
                    @else
                        <div class="flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-500 dark:border-white/10 dark:text-slate-400">
                            <i class="bi bi-terminal mb-2 text-xl text-slate-400"></i>
                            {{ __('Install the agent to start receiving data.') }}
                        </div>
                    @endif
                </a>
            @endforeach
        </div>
    @endif
</div>
