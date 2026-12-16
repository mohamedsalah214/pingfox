@php
    $banner = [
        'up' => ['text' => __('All systems operational'), 'icon' => 'bi-check-lg', 'class' => 'from-emerald-500 to-teal-500 shadow-emerald-500/30'],
        'degraded' => ['text' => __('Some systems are having issues'), 'icon' => 'bi-exclamation-lg', 'class' => 'from-amber-500 to-orange-500 shadow-amber-500/30'],
        'down' => ['text' => __('Major outage'), 'icon' => 'bi-x-lg', 'class' => 'from-rose-500 to-red-600 shadow-rose-500/30'],
        'maintenance' => ['text' => __('Scheduled maintenance in progress'), 'icon' => 'bi-cone-striped', 'class' => 'from-sky-500 to-indigo-500 shadow-sky-500/30'],
        'unknown' => ['text' => __('Checking the status of our services'), 'icon' => 'bi-hourglass-split', 'class' => 'from-slate-500 to-slate-600 shadow-slate-500/30'],
    ][$page['overall']];

    $barClass = fn ($uptime) => match (true) {
        $uptime === null => 'bg-slate-200 dark:bg-white/[0.07]',
        $uptime >= 99.5 => 'bg-emerald-500 dark:bg-emerald-400/90',
        $uptime >= 95 => 'bg-amber-400',
        default => 'bg-rose-500',
    };

    $format = fn ($value) => rtrim(rtrim(number_format($value, 2), '0'), '.').'%';
    $title = $page['title'];
@endphp
<!DOCTYPE html>
<html @include('partials.html-attributes')>
<head>
    @include('partials.head')
    <meta http-equiv="refresh" content="60">
    <meta name="description" content="{{ $banner['text'] }}">
    <link rel="alternate" type="application/json" href="{{ route('status-page.json', $slug) }}">
</head>
<body class="relative min-h-screen">
    <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-96 bg-[radial-gradient(50%_70%_at_50%_0%,rgba(16,185,129,.14),transparent_70%)]"></div>

    <div class="mx-auto max-w-3xl px-5 pb-12 pt-14">
        <header class="mb-10 text-center">
            <h1 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $page['title'] }}</h1>
            @if ($page['description'])
                <p class="mt-2 text-slate-500 dark:text-slate-400">{{ $page['description'] }}</p>
            @endif
        </header>

        <div class="mb-8 flex items-center gap-4 rounded-2xl bg-gradient-to-l p-5 text-white shadow-xl {{ $banner['class'] }}">
            <span class="inline-flex size-11 items-center justify-center rounded-full bg-white/20 text-xl"><i class="bi {{ $banner['icon'] }}"></i></span>
            <div>
                <div class="text-lg font-bold">{{ $banner['text'] }}</div>
                <div class="text-xs text-white/80">{{ __('Updated :time', ['time' => \Illuminate\Support\Carbon::parse($page['generated_at'])->format('Y-m-d H:i')]) }}</div>
            </div>
        </div>

        @foreach ($page['maintenance'] ?? [] as $window)
            @php
                $from = \Illuminate\Support\Carbon::parse($window['starts_at']);
                $to = \Illuminate\Support\Carbon::parse($window['ends_at']);
            @endphp
            <div @class([
                'mb-4 flex items-start gap-3 rounded-2xl border p-4 text-sm',
                'border-sky-500/30 bg-sky-500/[0.07]' => $window['active'],
                'border-slate-200 bg-white dark:border-white/[0.07] dark:bg-white/[0.025]' => ! $window['active'],
            ])>
                <i class="bi bi-cone-striped mt-0.5 text-sky-500"></i>
                <div class="min-w-0">
                    <div class="font-semibold text-slate-900 dark:text-white" dir="auto">
                        {{ $window['active'] ? __('Maintenance in progress: :title', ['title' => $window['title']]) : __('Planned maintenance: :title', ['title' => $window['title']]) }}
                    </div>
                    <div class="mt-0.5 text-slate-500 dark:text-slate-400">
                        <span class="ltr">{{ $from->format('Y-m-d H:i') }} → {{ $to->format($to->isSameDay($from) ? 'H:i' : 'Y-m-d H:i') }}</span>
                    </div>
                    @if ($window['description'])
                        <p class="mt-1 text-slate-600 dark:text-slate-300" dir="auto">{{ $window['description'] }}</p>
                    @endif
                </div>
            </div>
        @endforeach

        <div class="panel divide-y divide-slate-100 dark:divide-white/[0.06]">
            @forelse ($page['monitors'] as $service)
                @php $status = \App\Enums\MonitorStatus::from($service['status']); @endphp
                <div class="p-5 sm:p-6">
                    <div class="mb-3 flex items-center gap-3">
                        <x-status-dot :status="$status" />
                        <span class="flex-1 font-semibold text-slate-900 dark:text-white">{{ $service['name'] }}</span>
                        @if ($service['uptime'] !== null)
                            <span class="ltr text-sm tabular-nums text-slate-500">{{ $format($service['uptime']) }}</span>
                        @endif
                        @if ($service['in_maintenance'] ?? false)
                            <span class="chip bg-sky-500/10 text-sky-700 dark:text-sky-300"><i class="bi bi-cone-striped"></i> {{ __('Maintenance') }}</span>
                        @else
                            <x-status-badge :status="$status" />
                        @endif
                    </div>
                    <div class="beats" role="img" aria-label="{{ __('Uptime over the last :days days', ['days' => $page['days']]) }}">
                        @foreach ($service['bars'] as $bar)
                            <span @class(['h-9 flex-1 rounded-[3px] transition hover:opacity-70', $barClass($bar['uptime']), 'max-sm:hidden' => $loop->index < count($service['bars']) - 30])
                                  title="{{ $bar['date'] }} — {{ $bar['uptime'] === null ? __('No data') : $format($bar['uptime']) }}"></span>
                        @endforeach
                    </div>
                    <div class="ltr mt-2 flex justify-between text-[11px] text-slate-400">
                        <span><span class="sm:hidden">{{ __(':days days ago', ['days' => 30]) }}</span><span class="max-sm:hidden">{{ __(':days days ago', ['days' => $page['days']]) }}</span></span>
                        <span>{{ __('Today') }}</span>
                    </div>
                </div>
            @empty
                <div class="p-12 text-center text-slate-400">{{ __('No services on this page yet.') }}</div>
            @endforelse
        </div>

        <footer class="mt-10 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 text-sm text-slate-400">
            <span class="inline-flex items-center gap-2">
                <x-logo size="size-5" class="rounded-md shadow-none" />
                {{ __('Powered by') }} <a href="https://github.com/mohamedsalah214/pingfox" target="_blank" rel="noopener" class="font-semibold text-slate-600 hover:text-emerald-600 dark:text-slate-300">{{ __('Pingfox') }}</a>
            </span>
            <x-locale-switch class="!border-0 !bg-transparent !px-0 !text-slate-400 hover:!text-emerald-600" />
        </footer>
    </div>
</body>
</html>
