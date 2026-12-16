<div wire:poll.30s>
    <div class="mb-8 flex flex-wrap items-end gap-4">
        <div class="me-auto">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">{{ __('Maintenance') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Plan a deploy or a server move: covered monitors are not checked, send no alerts, and the time does not count against uptime.') }}</p>
        </div>
        <a href="{{ route('maintenance.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('Plan maintenance') }}</a>
    </div>

    @if ($active->isEmpty() && $upcoming->isEmpty() && $past->isEmpty())
        <div class="panel flex flex-col items-center px-6 py-16 text-center">
            <span class="mb-4 inline-flex size-16 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-500/20 to-amber-500/5 text-3xl text-amber-600 dark:text-amber-400"><i class="bi bi-cone-striped"></i></span>
            <p class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('No maintenance planned') }}</p>
            <p class="mt-1 max-w-md text-sm text-slate-500 dark:text-slate-400">{{ __('Before a deploy or a server restart, plan a window so nobody gets woken up by alerts that are expected.') }}</p>
            <a href="{{ route('maintenance.create') }}" class="btn btn-primary mt-6"><i class="bi bi-plus-lg"></i> {{ __('Plan maintenance') }}</a>
        </div>
    @endif

    @foreach ([
        'active' => [__('In progress'), $active],
        'upcoming' => [__('Upcoming'), $upcoming],
        'past' => [__('Past'), $past],
    ] as $group => [$heading, $windows])
        @if ($windows->isNotEmpty())
            <h2 class="mb-3 mt-8 text-sm font-semibold text-slate-500 first:mt-0 dark:text-slate-400">{{ $heading }}</h2>
            <div class="space-y-3">
                @foreach ($windows as $window)
                    <div wire:key="mw-{{ $window->id }}" @class([
                        'panel flex flex-wrap items-start gap-4 p-5',
                        '!border-amber-500/40 bg-gradient-to-b from-amber-500/[0.06] to-transparent' => $group === 'active',
                        'opacity-70' => $group === 'past',
                    ])>
                        <span @class([
                            'inline-flex size-10 shrink-0 items-center justify-center rounded-xl text-lg',
                            'bg-amber-500/15 text-amber-600 dark:text-amber-400' => $group === 'active',
                            'bg-sky-500/10 text-sky-600 dark:text-sky-400' => $group === 'upcoming',
                            'bg-slate-100 text-slate-500 dark:bg-white/[0.06] dark:text-slate-400' => $group === 'past',
                        ])><i class="bi {{ $group === 'past' ? 'bi-check2' : 'bi-cone-striped' }}"></i></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-slate-900 dark:text-white" dir="auto">{{ $window->title }}</span>
                                @if ($group === 'active')
                                    <span class="chip bg-amber-500/10 text-amber-700 dark:text-amber-300">{{ __('Ends :time', ['time' => $window->ends_at->diffForHumans()]) }}</span>
                                @elseif ($group === 'upcoming')
                                    <span class="chip bg-sky-500/10 text-sky-700 dark:text-sky-300">{{ __('Starts :time', ['time' => $window->starts_at->diffForHumans()]) }}</span>
                                @endif
                            </div>
                            <div class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                                <i class="bi bi-calendar3"></i>
                                <span class="ltr">{{ $window->starts_at->format('Y-m-d H:i') }} → {{ $window->ends_at->format($window->ends_at->isSameDay($window->starts_at) ? 'H:i' : 'Y-m-d H:i') }}</span>
                                · {{ $window->starts_at->diffForHumans($window->ends_at, \Carbon\CarbonInterface::DIFF_ABSOLUTE, false, 2) }}
                            </div>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @if ($window->all_monitors)
                                    <span class="chip chip-muted"><i class="bi bi-collection"></i> {{ __('All monitors') }}</span>
                                @else
                                    @foreach ($window->monitors->take(6) as $monitor)
                                        <span class="chip chip-muted" dir="auto">{{ $monitor->name }}</span>
                                    @endforeach
                                    @if ($window->monitors->count() > 6)
                                        <span class="chip chip-muted">+{{ $window->monitors->count() - 6 }}</span>
                                    @endif
                                @endif
                            </div>
                            @if ($window->description)
                                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300" dir="auto">{{ $window->description }}</p>
                            @endif
                        </div>
                        <div class="flex gap-2">
                            @if ($group === 'active')
                                <button type="button" class="btn btn-ghost btn-sm" wire:click="endNow({{ $window->id }})"><i class="bi bi-stop-circle"></i> {{ __('End now') }}</button>
                            @endif
                            @if ($group !== 'past')
                                <a href="{{ route('maintenance.edit', $window) }}" class="btn btn-ghost btn-sm btn-icon" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                            @endif
                            <button type="button" class="btn btn-ghost btn-sm btn-icon text-rose-600" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                                    wire:click="delete({{ $window->id }})" wire:confirm="{{ __('Delete ":name"?', ['name' => $window->title]) }}"><i class="bi bi-trash3"></i></button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endforeach
</div>
