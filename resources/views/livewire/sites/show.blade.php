@php
    use App\Enums\MonitorStatus;
    use App\Models\SiteMetric;
    use App\Models\SiteRule;

    $isDown = $site->status === MonitorStatus::Down;
    $hex = $site->status->hex();
    $endpoint = $baseUrl.'/api/sites/report';
    $token = $site->token;

    $curl = <<<TXT
curl -X POST {$endpoint} \\
  -H "Authorization: Bearer {$token}" \\
  -H "Content-Type: application/json" \\
  -d '{"metrics": {"users": {"total": 1520, "today": 12}, "orders": {"today": 34, "revenue": 18250.5}}}'
TXT;

    $laravelPush = <<<TXT
// routes/console.php: send your numbers every minute.
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    Http::withToken(env('PINGFOX_TOKEN'))->post('{$endpoint}', [
        'metrics' => [
            'users' => [
                'total' => \App\Models\User::count(),
                'today' => \App\Models\User::whereDate('created_at', today())->count(),
            ],
            'orders' => [
                'today' => \App\Models\Order::whereDate('created_at', today())->count(),
                'revenue_today' => \App\Models\Order::whereDate('created_at', today())->sum('total'),
                'pending' => \App\Models\Order::where('status', 'pending')->count(),
            ],
        ],
    ]);
})->everyMinute();

// .env
PINGFOX_TOKEN={$token}
TXT;

    $laravelEvent = <<<TXT
// Anywhere in your code, e.g. when a payment fails:
Http::withToken(env('PINGFOX_TOKEN'))->post('{$endpoint}', [
    'events' => [[
        'level' => 'error', // info | success | warning | error
        'title' => 'Payment failed',
        'body'  => "Order #{\$order->id}: card declined",
    ]],
]);
TXT;

    $laravelPull = <<<'TXT'
// routes/web.php: Pingfox reads this URL on a schedule.
Route::get('/pingfox/metrics', function () {
    abort_unless(hash_equals((string) env('PINGFOX_SECRET'), (string) request()->bearerToken()), 403);

    return [
        'users'  => ['total' => \App\Models\User::count()],
        'orders' => [
            'today'   => \App\Models\Order::whereDate('created_at', today())->count(),
            'pending' => \App\Models\Order::where('status', 'pending')->count(),
        ],
        'events' => [], // optional, same shape as pushed events
    ];
});
TXT;
@endphp

<div wire:poll.{{ $this->pollSeconds() }}s>
    <a href="{{ route('sites.index') }}" class="mb-5 inline-flex items-center gap-1.5 text-sm text-slate-500 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
        <i class="bi bi-arrow-left rtl:rotate-180"></i> {{ __('Sites') }}
    </a>

    {{-- Hero --}}
    <div @class(['panel relative mb-6 overflow-hidden p-6 sm:p-8', '!border-rose-500/40' => $isDown])>
        <div aria-hidden="true" class="pointer-events-none absolute -top-32 -start-20 size-80 rounded-full blur-3xl" style="background: {{ $hex }}22"></div>

        <div class="relative flex flex-wrap items-start gap-5">
            <span class="inline-flex size-14 shrink-0 items-center justify-center rounded-2xl text-2xl text-white shadow-lg"
                  style="background: linear-gradient(135deg, {{ $hex }}, {{ $hex }}bb); box-shadow: 0 10px 30px -10px {{ $hex }}">
                <i class="bi bi-window-stack"></i>
            </span>

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">{{ $site->name }}</h1>
                    <x-status-badge :status="$site->status" class="text-sm" />
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-500 dark:text-slate-400">
                    @if ($site->url)
                        <a href="{{ $site->url }}" target="_blank" rel="noopener" class="ltr inline-flex items-center gap-1 hover:text-emerald-600 dark:hover:text-emerald-400">{{ $site->host() }} <i class="bi bi-box-arrow-up-right text-xs"></i></a>
                    @endif
                    <span class="inline-flex items-center gap-1">
                        <i class="bi {{ $site->pulls() ? 'bi-cloud-download' : 'bi-send' }}"></i>
                        {{ $site->pulls() ? __('Pulled every :seconds s', ['seconds' => $site->pull_interval_seconds]) : __('Pushes to Pingfox') }}
                    </span>
                    <span class="inline-flex items-center gap-1"><i class="bi bi-clock-history"></i>
                        {{ $site->last_received_at ? __('Updated :ago', ['ago' => $site->last_received_at->diffForHumans()]) : __('No data yet') }}</span>
                    <span class="inline-flex items-center gap-1"><i class="bi bi-123"></i> {{ trans_choice('{0} No metrics|{1} :count metric|[2,*] :count metrics', $allMetrics->count()) }}</span>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @if ($site->url)
                    <a href="{{ $site->url }}" target="_blank" rel="noopener" class="btn btn-primary"><i class="bi bi-box-arrow-up-right"></i> {{ __('Open site') }}</a>
                @endif
                @if ($site->pulls())
                    <button type="button" class="btn btn-ghost" wire:click="pullNow" wire:loading.attr="disabled" wire:target="pullNow">
                        <i class="bi bi-arrow-repeat" wire:loading.class="animate-spin" wire:target="pullNow"></i> {{ __('Pull now') }}
                    </button>
                @endif
                <button type="button" class="btn btn-ghost" wire:click="toggle">
                    @if ($site->is_active)
                        <i class="bi bi-pause-fill"></i> {{ __('Pause') }}
                    @else
                        <i class="bi bi-play-fill"></i> {{ __('Resume') }}
                    @endif
                </button>
                <a href="{{ route('sites.edit', $site) }}" class="btn btn-ghost btn-icon" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                <button type="button" class="btn btn-danger btn-icon" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                        wire:click="delete" wire:confirm="{{ __('Delete ":name" and all its history?', ['name' => $site->name]) }}">
                    <i class="bi bi-trash3"></i>
                </button>
            </div>
        </div>

        @if ($site->last_error || $isDown)
            <div class="relative mt-6 flex items-start gap-3 rounded-xl border border-rose-500/25 bg-rose-500/[0.07] p-4 text-sm">
                <i class="bi bi-exclamation-octagon mt-0.5 text-rose-500"></i>
                <div>
                    <div class="font-semibold text-rose-700 dark:text-rose-300">
                        {{ $site->pulls() ? __('Pingfox can\'t read the metrics URL') : __('No data for :duration', ['duration' => $site->last_received_at?->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE)]) }}
                    </div>
                    @if ($site->last_error)
                        <div class="ltr mt-0.5 break-all text-rose-600/80 dark:text-rose-300/70">{{ $site->last_error }}</div>
                    @endif
                </div>
            </div>
        @endif
    </div>

    @if ($allMetrics->isNotEmpty())
        {{-- Edit one metric --}}
        @if ($editingId)
            <form wire:submit="saveMetric" class="panel mb-6 p-5" wire:key="edit-{{ $editingId }}">
                <div class="mb-4 flex items-center gap-2">
                    <i class="bi bi-sliders text-slate-400"></i>
                    <h2 class="panel-title me-auto">{{ __('Edit metric') }} <span class="ltr ms-1 font-mono text-xs font-normal text-slate-400">{{ $allMetrics->firstWhere('id', $editingId)?->key }}</span></h2>
                    <button type="button" class="btn btn-ghost btn-sm" wire:click="cancelMetric">{{ __('Cancel') }}</button>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="label" for="metricLabel">{{ __('Name') }}</label>
                        <input id="metricLabel" type="text" @class(['input', 'input-invalid' => $errors->has('metricLabel')]) wire:model="metricLabel">
                        @error('metricLabel') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="metricFormat">{{ __('Format') }}</label>
                        <select id="metricFormat" class="input" wire:model="metricFormat">
                            <option value="number">{{ __('Number') }}</option>
                            <option value="money">{{ __('Money') }}</option>
                            <option value="percent">{{ __('Percent') }}</option>
                            <option value="bytes">{{ __('Bytes') }}</option>
                            <option value="duration">{{ __('Duration (seconds)') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="metricUnit">{{ __('Unit') }} <span class="font-normal text-slate-400">({{ __('optional') }})</span></label>
                        <input id="metricUnit" type="text" class="input" wire:model="metricUnit" placeholder="{{ __('e.g. EGP') }}">
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-5">
                    <x-toggle wire:model="metricPinned" :label="__('Pin to the top and the sites list')" />
                    <x-toggle wire:model="metricHidden" :label="__('Hide')" />
                    <span class="me-auto"></span>
                    <button type="button" class="btn btn-ghost btn-sm text-rose-600" wire:click="deleteMetric({{ $editingId }})"
                            wire:confirm="{{ __('Delete this metric and its history?') }}"><i class="bi bi-trash3"></i> {{ __('Delete') }}</button>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check2"></i> {{ __('Save') }}</button>
                </div>
            </form>
        @endif

        {{-- Numbers --}}
        <div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4">
            @foreach ($metrics as $metric)
                @php
                    $dayAgo = $series['dayAgo'][$metric->id] ?? null;
                    $change = $metric->change($dayAgo);
                    $pct = $change !== null && $dayAgo ? $change / abs($dayAgo) * 100 : null;
                    $color = $colors[$metric->key] ?? null;
                @endphp
                <div wire:key="metric-{{ $metric->id }}" @class([
                    'panel group relative flex flex-col p-4 transition',
                    'ring-2' => $color,
                ]) @if ($color) style="--tw-ring-color: {{ $color }}" @endif>
                    <div class="flex items-start gap-2">
                        <button type="button" class="min-w-0 flex-1 text-start" wire:click="toggleChart(@js($metric->key))" title="{{ __('Show on the chart') }}">
                            <span class="block truncate text-xs font-medium text-slate-500 dark:text-slate-400">
                                @if ($metric->is_pinned)<i class="bi bi-pin-angle-fill me-0.5 text-emerald-500"></i>@endif{{ $metric->name() }}
                            </span>
                            <span class="ltr mt-1 block truncate text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $metric->display() }}</span>
                        </button>
                        <button type="button" class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg text-slate-400 opacity-0 transition hover:bg-slate-100 hover:text-slate-700 focus:opacity-100 group-hover:opacity-100 dark:hover:bg-white/10 dark:hover:text-white"
                                wire:click="editMetric({{ $metric->id }})" title="{{ __('Edit metric') }}" aria-label="{{ __('Edit metric') }}">
                            <i class="bi bi-three-dots"></i>
                        </button>
                    </div>
                    <div class="mt-1 h-4 text-xs">
                        @if ($change !== null && abs($change) > 0)
                            <span @class(['ltr font-semibold tabular-nums', 'text-emerald-600 dark:text-emerald-400' => $change > 0, 'text-rose-600 dark:text-rose-400' => $change < 0])>
                                {{ $change > 0 ? '▲' : '▼' }} {{ $metric->display(abs($change)) }}@if ($pct !== null) ({{ number_format(abs($pct), abs($pct) < 10 ? 1 : 0) }}%)@endif
                            </span>
                            <span class="text-slate-400">{{ __('vs 24h ago') }}</span>
                        @elseif ($dayAgo !== null)
                            <span class="text-slate-400">{{ __('No change in 24h') }}</span>
                        @endif
                    </div>
                    @isset($series['spark'][$metric->id])
                        <x-sparkline class="mt-3" :values="$series['spark'][$metric->id]" :color="$color ?? '#10b981'" :height="36" />
                    @endisset
                </div>
            @endforeach
        </div>

        {{-- Chart --}}
        <div class="panel mb-6">
            <div class="panel-header">
                <h2 class="panel-title me-auto">{{ __('History') }}</h2>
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
                @if ($chartKeys === [])
                    <p class="py-16 text-center text-sm text-slate-400">{{ __('Click a number above to draw its history (up to four at once).') }}</p>
                @endif
                {{-- Shown and hidden outside wire:ignore, so Livewire can still toggle it. --}}
                <div @class(['hidden' => $chartKeys === []])>
                    <div wire:ignore x-data="metricChart(@js($chart), { unit: 'number' })" @site-chart.window="update($event.detail.chart)" class="relative h-72 w-full min-w-0">
                        <canvas x-ref="canvas"></canvas>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="mb-6 grid gap-6 lg:grid-cols-2">
        {{-- Events --}}
        <div class="panel overflow-hidden">
            <div class="panel-header">
                <h2 class="panel-title me-auto">{{ __('Events') }}</h2>
                <div class="inline-flex rounded-lg bg-slate-100 p-0.5 dark:bg-white/[0.05]">
                    @foreach (['all' => __('All'), 'problems' => __('Problems')] as $key => $label)
                        <button type="button" wire:click="setEvents('{{ $key }}')" @class([
                            'rounded-md px-3 py-1 text-xs font-semibold transition',
                            'bg-white text-slate-900 shadow-sm dark:bg-white/15 dark:text-white' => $eventFilter === $key,
                            'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white' => $eventFilter !== $key,
                        ])>{{ $label }}</button>
                    @endforeach
                </div>
            </div>
            <ul class="max-h-[28rem] divide-y divide-slate-100 overflow-y-auto dark:divide-white/[0.06]">
                @forelse ($events as $event)
                    <li class="flex gap-3 px-5 py-3" wire:key="event-{{ $event->id }}">
                        <i class="bi {{ $event->icon() }} mt-0.5"></i>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-baseline gap-x-2">
                                <span class="font-medium text-slate-900 dark:text-white" dir="auto">{{ $event->title }}</span>
                                <span class="text-xs text-slate-400" title="{{ $event->occurred_at->format('Y-m-d H:i:s') }}">{{ $event->occurred_at->diffForHumans() }}</span>
                            </div>
                            @if ($event->body)
                                <p class="mt-0.5 break-words text-sm text-slate-500 dark:text-slate-400" dir="auto">{{ $event->body }}</p>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-12 text-center text-sm text-slate-400">
                        {{ $eventFilter === 'problems' ? __('No warnings or errors.') : __('No events yet. Send one when something happens (a failed payment, a big order, a deploy).') }}
                    </li>
                @endforelse
            </ul>
        </div>

        {{-- Alert rules --}}
        <div class="panel">
            <div class="panel-header"><h2 class="panel-title">{{ __('Alerts on numbers') }}</h2></div>
            <div class="p-5">
                @if ($rules->isNotEmpty())
                    <ul class="mb-5 space-y-2">
                        @foreach ($rules as $rule)
                            @php $ruleMetric = $allMetrics->firstWhere('key', $rule->metric_key); @endphp
                            <li class="flex items-center gap-3 rounded-xl border border-slate-200 px-3 py-2 dark:border-white/10" wire:key="rule-{{ $rule->id }}">
                                <i @class(['bi', 'bi-bell-fill text-rose-500' => $rule->is_alerting, 'bi-bell text-slate-400' => ! $rule->is_alerting])></i>
                                <span @class(['min-w-0 flex-1 truncate text-sm', 'text-slate-400 line-through' => ! $rule->is_active, 'text-slate-800 dark:text-slate-200' => $rule->is_active])>
                                    <bdi>{{ $ruleMetric?->name() ?? $rule->metric_key }}</bdi> <span class="ltr inline-block font-semibold">{{ $rule->operator }} {{ $ruleMetric ? $ruleMetric->display($rule->threshold) : $rule->threshold }}</span>
                                </span>
                                @if ($rule->is_alerting)
                                    <span class="chip bg-rose-500/10 text-rose-600 dark:text-rose-300">{{ __('Alerting') }}</span>
                                @endif
                                <button type="button" class="btn btn-ghost btn-icon btn-sm" wire:click="toggleRule({{ $rule->id }})" title="{{ $rule->is_active ? __('Pause') : __('Resume') }}" aria-label="{{ $rule->is_active ? __('Pause') : __('Resume') }}">
                                    <i class="bi {{ $rule->is_active ? 'bi-pause' : 'bi-play' }}"></i>
                                </button>
                                <button type="button" class="btn btn-ghost btn-icon btn-sm text-rose-600" wire:click="deleteRule({{ $rule->id }})" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($allMetrics->isEmpty())
                    <p class="text-sm text-slate-400">{{ __('Once the site sends numbers, you can get an alert when one crosses a line, e.g. orders today below 1, or failed payments above 5.') }}</p>
                @else
                    <form wire:submit="addRule" class="space-y-3">
                        <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('Alert me when') }}</p>
                        <div class="flex flex-wrap gap-2">
                            <select class="input min-w-0 flex-[2_1_10rem]" wire:model="ruleKey" aria-label="{{ __('metric') }}">
                                @foreach ($allMetrics as $metric)
                                    <option value="{{ $metric->key }}">{{ $metric->name() }}</option>
                                @endforeach
                            </select>
                            <select class="input ltr w-20 flex-none" wire:model="ruleOperator" aria-label="{{ __('condition') }}">
                                @foreach (SiteRule::OPERATORS as $op)
                                    <option value="{{ $op }}">{{ $op }}</option>
                                @endforeach
                            </select>
                            <input type="number" step="any" @class(['input ltr min-w-0 flex-[1_1_6rem]', 'input-invalid' => $errors->has('ruleThreshold')]) wire:model="ruleThreshold" placeholder="0" aria-label="{{ __('value') }}">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('Add') }}</button>
                        </div>
                        @error('ruleThreshold') <p class="error">{{ $message }}</p> @enderror
                        <p class="hint">{{ __('Alerts go to your default alert channels, once when the condition starts and once when it ends.') }}</p>
                    </form>
                @endif
            </div>
        </div>
    </div>

    @if ($hidden->isNotEmpty())
        <div class="panel mb-6 p-5">
            <h2 class="panel-title mb-3">{{ __('Hidden metrics') }}</h2>
            <div class="flex flex-wrap gap-2">
                @foreach ($hidden as $metric)
                    <button type="button" class="chip bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-white/[0.06] dark:text-slate-300" wire:click="editMetric({{ $metric->id }})">
                        <i class="bi bi-eye-slash"></i> {{ $metric->name() }}
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Connect --}}
    <div class="panel" wire:key="connect-{{ substr($site->token_hash, 0, 12) }}"
         x-data="{
            tab: @js($site->pulls() ? 'pull' : 'push'),
            open: @js(! $site->hasReceived()),
            copied: null,
            snippets: @js(['curl' => $curl, 'push' => $laravelPush, 'event' => $laravelEvent, 'pull' => $laravelPull]),
            async copy(which) { try { await navigator.clipboard.writeText(this.snippets[which]); this.copied = which; setTimeout(() => this.copied = null, 1500) } catch (e) {} },
         }">
        <button type="button" class="panel-header w-full text-start" @click="open = !open">
            <i class="bi bi-plug text-slate-400"></i>
            <h2 class="panel-title me-auto">{{ $site->hasReceived() ? __('Connection & code') : __('Connect your site') }}</h2>
            <i class="bi text-slate-400" :class="open ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
        </button>

        <div x-show="open" x-collapse.duration.200ms class="space-y-5 p-5">
            <p class="text-sm text-slate-600 dark:text-slate-300">{{ __('Send any JSON you like: every number inside it becomes a metric, named by its path (users.total, orders.today…). Nested objects are fine, nothing has a fixed name, and new numbers appear by themselves.') }}</p>

            <div class="inline-flex rounded-lg bg-slate-100 p-0.5 dark:bg-white/[0.05]">
                @foreach (['push' => ['bi-send', __('Push (recommended)')], 'events' => ['bi-lightning', __('Events')], 'pull' => ['bi-cloud-download', __('Pull')]] as $key => [$icon, $label])
                    <button type="button" @click="tab = '{{ $key }}'" class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
                            :class="tab === '{{ $key }}' ? 'bg-white text-slate-900 shadow-sm dark:bg-white/15 dark:text-white' : 'text-slate-500 dark:text-slate-400'">
                        <i class="bi {{ $icon }}"></i> {{ $label }}
                    </button>
                @endforeach
            </div>

            @foreach (['push' => [['curl', __('Try it from a terminal:')], ['push', __('In a Laravel app, send numbers every minute:')]], 'events' => [['event', __('Send an event when something happens. Errors alert you right away:')]], 'pull' => [['pull', __('Or expose a URL and set it as the metrics URL in this site\'s settings:')]]] as $tab => $blocks)
                <div x-show="tab === '{{ $tab }}'" @if ($tab !== 'push') x-cloak @endif class="space-y-4">
                    @foreach ($blocks as [$snippet, $intro])
                        <div>
                            <p class="mb-2 text-sm text-slate-600 dark:text-slate-300">{{ $intro }}</p>
                            <div class="relative">
                                <pre class="ltr overflow-x-auto rounded-xl bg-slate-900 p-4 pe-12 text-xs leading-relaxed text-emerald-300 dark:bg-black/40" x-text="snippets['{{ $snippet }}']"></pre>
                                <button type="button" class="absolute end-2 top-2 inline-flex size-8 items-center justify-center rounded-lg text-slate-400 hover:bg-white/10 hover:text-white" @click="copy('{{ $snippet }}')" aria-label="{{ __('Copy') }}">
                                    <i class="bi" :class="copied === '{{ $snippet }}' ? 'bi-check2 text-emerald-400' : 'bi-copy'"></i>
                                </button>
                            </div>
                        </div>
                    @endforeach
                    @if ($tab === 'pull' && ! $site->pulls())
                        <a href="{{ route('sites.edit', $site) }}" class="btn btn-ghost btn-sm"><i class="bi bi-gear"></i> {{ __('Switch this site to pull') }}</a>
                    @endif
                </div>
            @endforeach

            <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4 text-xs text-slate-500 dark:border-white/[0.06] dark:text-slate-400">
                <i class="bi bi-shield-lock"></i>
                <span class="me-auto">{{ __('The token identifies this site only. Keep it in your .env, never in public code.') }}</span>
                <button type="button" class="btn btn-ghost btn-sm" wire:click="regenerateToken"
                        wire:confirm="{{ __('Create a new token? The site will stop sending data until you update its token.') }}">
                    <i class="bi bi-arrow-repeat"></i> {{ __('New token') }}
                </button>
            </div>
        </div>
    </div>
</div>
