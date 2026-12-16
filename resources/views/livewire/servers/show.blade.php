@php
    use App\Enums\MonitorStatus;
    use App\Models\Server;
    $isDown = $server->status === MonitorStatus::Down;
    $hex = $server->status->hex();
@endphp

<div wire:poll.{{ $this->pollSeconds() }}s>
    <a href="{{ route('servers.index') }}" class="mb-5 inline-flex items-center gap-1.5 text-sm text-slate-500 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
        <i class="bi bi-arrow-left rtl:rotate-180"></i> {{ __('Servers') }}
    </a>

    {{-- Hero --}}
    <div @class(['panel relative mb-6 overflow-hidden p-6 sm:p-8', '!border-rose-500/40' => $isDown])>
        <div aria-hidden="true" class="pointer-events-none absolute -top-32 -start-20 size-80 rounded-full blur-3xl" style="background: {{ $hex }}22"></div>

        <div class="relative flex flex-wrap items-start gap-5">
            <span class="inline-flex size-14 shrink-0 items-center justify-center rounded-2xl text-2xl text-white shadow-lg"
                  style="background: linear-gradient(135deg, {{ $hex }}, {{ $hex }}bb); box-shadow: 0 10px 30px -10px {{ $hex }}">
                <i class="bi {{ $server->osIcon() }}"></i>
            </span>

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">{{ $server->name }}</h1>
                    <x-status-badge :status="$server->status" class="text-sm" />
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-500 dark:text-slate-400">
                    @if ($server->hostname)<span class="inline-flex items-center gap-1"><i class="bi bi-pc-display"></i> <span class="ltr">{{ $server->hostname }}</span></span>@endif
                    @if ($server->os)<span>{{ $server->os }}</span>@endif
                    @if ($server->cpu_cores)<span class="inline-flex items-center gap-1"><i class="bi bi-cpu"></i> {{ trans_choice('{1} :count core|[2,*] :count cores', $server->cpu_cores) }}</span>@endif
                    @if ($server->humanUptime())<span class="inline-flex items-center gap-1"><i class="bi bi-arrow-up-circle"></i> {{ __('Up for :time', ['time' => $server->humanUptime()]) }}</span>@endif
                    <span class="inline-flex items-center gap-1"><i class="bi bi-clock-history"></i>
                        {{ $server->last_seen_at ? __('Reported :ago', ['ago' => $server->last_seen_at->diffForHumans()]) : __('Never reported') }}</span>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="button" class="btn btn-ghost" wire:click="toggle">
                    @if ($server->is_active)
                        <i class="bi bi-pause-fill"></i> {{ __('Pause') }}
                    @else
                        <i class="bi bi-play-fill"></i> {{ __('Resume') }}
                    @endif
                </button>
                <a href="{{ route('servers.edit', $server) }}" class="btn btn-ghost btn-icon" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                <button type="button" class="btn btn-danger btn-icon" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                        wire:click="delete" wire:confirm="{{ __('Delete ":name" and all its history?', ['name' => $server->name]) }}">
                    <i class="bi bi-trash3"></i>
                </button>
            </div>
        </div>

        @if ($isDown)
            <div class="relative mt-6 flex items-start gap-3 rounded-xl border border-rose-500/25 bg-rose-500/[0.07] p-4 text-sm">
                <i class="bi bi-wifi-off mt-0.5 text-rose-500"></i>
                <div class="font-semibold text-rose-700 dark:text-rose-300">
                    {{ __('No report for :duration — the server or its agent may be down.', ['duration' => $server->last_seen_at?->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE)]) }}
                </div>
            </div>
        @endif
    </div>

    @if ($server->hasReported())
        {{-- Live numbers --}}
        <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="panel p-5">
                <x-meter :label="__('CPU')" icon="bi-cpu" :value="$server->cpu_percent" :threshold="$server->cpu_threshold" />
                <div class="mt-3 text-xs text-slate-500 dark:text-slate-400">
                    @if ($server->load_avg)
                        {{ __('Load') }} <span class="ltr font-medium text-slate-700 dark:text-slate-300">{{ collect($server->load_avg)->map(fn ($l) => number_format($l, 2))->implode(' · ') }}</span>
                    @else
                        <span class="truncate">{{ $server->cpu_model }}</span>
                    @endif
                </div>
            </div>
            <div class="panel p-5">
                <x-meter :label="__('Memory')" icon="bi-memory" :value="$server->ram_percent" :threshold="$server->ram_threshold" />
                <div class="mt-3 text-xs text-slate-500 dark:text-slate-400">
                    <span class="ltr font-medium text-slate-700 dark:text-slate-300">{{ Server::bytes($server->ram_used) }} / {{ Server::bytes($server->ram_total) }}</span>
                    @if ($server->swap_total) · {{ __('Swap') }} <span class="ltr">{{ Server::bytes($server->swap_used) }}</span>@endif
                </div>
            </div>
            <div class="panel p-5">
                <x-meter :label="__('Fullest disk')" icon="bi-device-hdd" :value="$server->disk_percent" :threshold="$server->disk_threshold" />
                <div class="mt-3 text-xs text-slate-500 dark:text-slate-400">
                    {{ __('All disks') }} <span class="ltr font-medium text-slate-700 dark:text-slate-300">{{ Server::bytes($server->disk_used) }} / {{ Server::bytes($server->disk_total) }}</span>
                </div>
            </div>
            <div class="panel p-5">
                <div class="mb-1.5 text-xs font-medium text-slate-600 dark:text-slate-300"><i class="bi bi-arrow-down-up me-1 text-slate-400"></i>{{ __('Network') }}</div>
                <div class="ltr space-y-0.5 text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                    <div><span class="text-sky-500">↓</span> {{ Server::rate($server->net_rx_bps) }}</div>
                    <div><span class="text-rose-500">↑</span> {{ Server::rate($server->net_tx_bps) }}</div>
                </div>
            </div>
        </div>

        {{-- Charts --}}
        <div class="panel mb-6">
            <div class="panel-header">
                <h2 class="panel-title me-auto">{{ __('Usage') }}</h2>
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
            <div class="grid gap-6 p-5 lg:grid-cols-2">
                <div>
                    <div class="mb-2 text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('CPU · Memory · Disk') }}</div>
                    <div wire:ignore x-data="metricChart(@js($charts['usage']), { unit: 'percent' })" @server-charts.window="update($event.detail.charts.usage)" class="relative h-64 w-full min-w-0">
                        <canvas x-ref="canvas"></canvas>
                    </div>
                </div>
                <div>
                    <div class="mb-2 text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Network') }}</div>
                    <div wire:ignore x-data="metricChart(@js($charts['network']), { unit: 'bytes', fill: true })" @server-charts.window="update($event.detail.charts.network)" class="relative h-64 w-full min-w-0">
                        <canvas x-ref="canvas"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-6 grid gap-6 lg:grid-cols-2">
            {{-- Disks --}}
            <div class="panel">
                <div class="panel-header"><h2 class="panel-title">{{ __('Disks') }}</h2></div>
                <div class="space-y-4 p-5">
                    @forelse ($server->disks ?? [] as $disk)
                        <x-meter :label="$disk['mount']" icon="bi-hdd" :value="$disk['total'] ? $disk['used'] / $disk['total'] * 100 : null" :threshold="$server->disk_threshold"
                                 :detail="Server::bytes($disk['used']).' / '.Server::bytes($disk['total'])" />
                    @empty
                        <p class="text-sm text-slate-400">—</p>
                    @endforelse
                </div>
            </div>

            {{-- Processes --}}
            <div class="panel overflow-hidden">
                <div class="panel-header"><h2 class="panel-title">{{ __('Top processes') }}</h2></div>
                <table class="table-clean">
                    <thead><tr><th>{{ __('Process') }}</th><th>{{ __('CPU') }}</th><th>{{ __('Memory') }}</th></tr></thead>
                    <tbody>
                        @forelse ($server->processes ?? [] as $process)
                            <tr>
                                <td class="font-medium"><span class="ltr">{{ $process['name'] }}</span></td>
                                <td class="tabular-nums"><span class="ltr">{{ $process['cpu'] }}%</span></td>
                                <td class="tabular-nums"><span class="ltr">{{ $process['mem'] }}%</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-8 text-center text-slate-400">—</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Install the agent --}}
    <div class="panel" wire:key="install-{{ substr($server->token_hash, 0, 12) }}"
         x-data="{
            url: @js($baseUrl),
            token: @js($server->token),
            os: @js($server->isWindows() ? 'windows' : 'linux'),
            open: @js(! $server->hasReported()),
            copied: null,
            get local() { return /\/\/(localhost|127\.0\.0\.1)([:\/]|$)/.test(this.url) },
            get linux() { return `curl -fsSL ${this.url}/agent/pingfox-agent.sh | sudo PINGFOX_URL=${this.url} PINGFOX_TOKEN=${this.token} bash` },
            get windows() { return `$env:PINGFOX_URL='${this.url}'; $env:PINGFOX_TOKEN='${this.token}'; irm ${this.url}/agent/pingfox-agent.ps1 | iex` },
            async copy(which) { try { await navigator.clipboard.writeText(this[which]); this.copied = which; setTimeout(() => this.copied = null, 1500) } catch (e) {} },
         }">
        <button type="button" class="panel-header w-full text-start" @click="open = !open">
            <i class="bi bi-terminal text-slate-400"></i>
            <h2 class="panel-title me-auto">{{ $server->hasReported() ? __('Agent & install command') : __('Install the agent') }}</h2>
            <i class="bi text-slate-400" :class="open ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
        </button>

        <div x-show="open" x-collapse.duration.200ms class="space-y-5 p-5">
            <div class="inline-flex rounded-lg bg-slate-100 p-0.5 dark:bg-white/[0.05]">
                <button type="button" @click="os = 'linux'" class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
                        :class="os === 'linux' ? 'bg-white text-slate-900 shadow-sm dark:bg-white/15 dark:text-white' : 'text-slate-500 dark:text-slate-400'">
                    <i class="bi bi-ubuntu"></i> Linux
                </button>
                <button type="button" @click="os = 'windows'" class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
                        :class="os === 'windows' ? 'bg-white text-slate-900 shadow-sm dark:bg-white/15 dark:text-white' : 'text-slate-500 dark:text-slate-400'">
                    <i class="bi bi-windows"></i> Windows
                </button>
            </div>

            <div>
                <label class="label" for="pingfox-url">{{ __('Pingfox address (as the server sees it)') }}</label>
                <input id="pingfox-url" type="url" class="input ltr" x-model="url">
                <p class="hint text-amber-600 dark:text-amber-400" x-show="local" x-cloak>
                    <i class="bi bi-exclamation-triangle"></i> {{ __('Other machines can\'t reach localhost. Use this PC\'s network address or your public domain.') }}
                </p>
            </div>

            <div x-show="os === 'linux'">
                <p class="mb-2 text-sm text-slate-600 dark:text-slate-300">{{ __('Run on the server as root (Ubuntu, Debian, CentOS, Alma…):') }}</p>
                <div class="relative">
                    <pre class="ltr overflow-x-auto whitespace-pre-wrap break-all rounded-xl bg-slate-900 p-4 pe-12 text-xs leading-relaxed text-emerald-300 dark:bg-black/40" x-text="linux"></pre>
                    <button type="button" class="absolute end-2 top-2 inline-flex size-8 items-center justify-center rounded-lg text-slate-400 hover:bg-white/10 hover:text-white" @click="copy('linux')" aria-label="{{ __('Copy') }}">
                        <i class="bi" :class="copied === 'linux' ? 'bi-check2 text-emerald-400' : 'bi-copy'"></i>
                    </button>
                </div>
                <p class="hint">{{ __('Installs a small systemd service. Remove it with the same command ending in "bash -s uninstall".') }}</p>
            </div>

            <div x-show="os === 'windows'" x-cloak>
                <p class="mb-2 text-sm text-slate-600 dark:text-slate-300">{{ __('Run in PowerShell as Administrator:') }}</p>
                <div class="relative">
                    <pre class="ltr overflow-x-auto whitespace-pre-wrap break-all rounded-xl bg-slate-900 p-4 pe-12 text-xs leading-relaxed text-sky-300 dark:bg-black/40" x-text="windows"></pre>
                    <button type="button" class="absolute end-2 top-2 inline-flex size-8 items-center justify-center rounded-lg text-slate-400 hover:bg-white/10 hover:text-white" @click="copy('windows')" aria-label="{{ __('Copy') }}">
                        <i class="bi" :class="copied === 'windows' ? 'bi-check2 text-emerald-400' : 'bi-copy'"></i>
                    </button>
                </div>
                <p class="hint">{{ __('Installs a scheduled task that starts with Windows. Works on Windows 10/11 and Windows Server 2016+.') }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4 text-xs text-slate-500 dark:border-white/[0.06] dark:text-slate-400">
                <i class="bi bi-shield-lock"></i>
                <span class="me-auto">{{ __('The token identifies this server only. Keep it private.') }}</span>
                <button type="button" class="btn btn-ghost btn-sm" wire:click="regenerateToken"
                        wire:confirm="{{ __('Create a new token? The agent already installed will stop reporting until you reinstall it.') }}">
                    <i class="bi bi-arrow-repeat"></i> {{ __('New token') }}
                </button>
            </div>
        </div>
    </div>
</div>
