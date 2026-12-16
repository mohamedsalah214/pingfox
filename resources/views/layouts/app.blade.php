<!DOCTYPE html>
<html @include('partials.html-attributes')>
<head>
    @include('partials.head')
    @livewireStyles
</head>
<body class="min-h-screen" x-data="{ menu: false }">
    {{-- Ambient glow --}}
    <div aria-hidden="true" class="pointer-events-none fixed inset-x-0 top-0 -z-10 h-[420px] bg-[radial-gradient(60%_60%_at_70%_0%,rgba(16,185,129,.10),transparent_70%)] dark:bg-[radial-gradient(60%_60%_at_70%_0%,rgba(16,185,129,.16),transparent_70%)]"></div>

    {{-- Mobile top bar --}}
    <header class="sticky top-0 z-30 flex items-center gap-3 border-b border-slate-200/70 bg-white/80 px-4 py-3 backdrop-blur lg:hidden dark:border-white/[0.06] dark:bg-ink-950/80">
        <button type="button" class="btn btn-ghost btn-icon" @click="menu = true" aria-label="{{ __('Menu') }}"><i class="bi bi-list text-lg"></i></button>
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-bold"><x-logo size="size-7" /> {{ __('Pingfox') }}</a>
    </header>

    {{-- Sidebar (slides in from the start edge on mobile) --}}
    <div x-show="menu" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm lg:hidden" @click="menu = false"></div>

    <aside class="fixed inset-y-0 start-0 z-50 flex w-72 flex-col border-e border-slate-200/70 bg-white/90 backdrop-blur-xl transition-transform duration-300 ltr:-translate-x-full rtl:translate-x-full lg:z-20 lg:w-64 lg:ltr:translate-x-0 lg:rtl:translate-x-0 dark:border-white/[0.06] dark:bg-ink-900/80"
           :class="menu && '!translate-x-0'">
        <div class="flex items-center gap-3 px-5 pb-4 pt-6">
            <a href="{{ route('dashboard') }}" class="group flex min-w-0 items-center gap-3 rounded-xl" title="{{ __('Dashboard') }}">
                <x-logo class="transition group-hover:scale-105" />
                <div>
                    <div class="text-lg font-bold leading-5 text-slate-900 dark:text-white">{{ __('Pingfox') }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Uptime monitoring') }}</div>
                </div>
            </a>
            <button type="button" class="ms-auto text-slate-400 lg:hidden" @click="menu = false" aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
        </div>

        <nav class="flex-1 space-y-1 px-3 py-2">
            <a href="{{ route('dashboard') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('dashboard')])>
                <i class="bi bi-speedometer2"></i> {{ __('Dashboard') }}
            </a>
            <a href="{{ route('monitors.index') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('monitors.*')])>
                <i class="bi bi-broadcast"></i> {{ __('Monitors') }}
            </a>
            <a href="{{ route('servers.index') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('servers.*')])>
                <i class="bi bi-hdd-rack"></i> {{ __('Servers') }}
            </a>
            <a href="{{ route('sites.index') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('sites.*')])>
                <i class="bi bi-graph-up-arrow"></i> {{ __('Sites') }}
            </a>
            <a href="{{ route('channels.index') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('channels.*')])>
                <i class="bi bi-bell"></i> {{ __('Alert channels') }}
            </a>
            <a href="{{ route('status-pages.index') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('status-pages.*')])>
                <i class="bi bi-broadcast-pin"></i> {{ __('Status pages') }}
            </a>
            @php $maintenanceNow = \App\Models\MaintenanceWindow::query()->active()->count(); @endphp
            <a href="{{ route('maintenance.index') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('maintenance.*')])>
                <i class="bi bi-cone-striped"></i> {{ __('Maintenance') }}
                @if ($maintenanceNow > 0)
                    <span class="ms-auto rounded-md bg-amber-500/15 px-1.5 py-0.5 text-[10px] font-bold tabular-nums text-amber-600 dark:text-amber-400" title="{{ __('In progress') }}">{{ $maintenanceNow }}</span>
                @endif
            </a>

            <div class="px-3 pb-1 pt-5 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">{{ __('Account') }}</div>
            <a href="{{ route('account.profile') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('account.profile')])>
                <i class="bi bi-person"></i> {{ __('Profile') }}
            </a>
            <a href="{{ route('account.security') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('account.security')])>
                <i class="bi bi-shield-lock"></i> {{ __('Security') }}
                @if (auth()->user()->hasTwoFactor())
                    <span class="ms-auto rounded-md bg-emerald-500/10 px-1.5 py-0.5 text-[10px] font-bold text-emerald-600 dark:text-emerald-400">2FA</span>
                @else
                    <span class="ms-auto rounded-md bg-slate-500/10 px-1.5 py-0.5 text-[10px] font-bold text-slate-500">{{ __('2FA off') }}</span>
                @endif
            </a>
        </nav>

        <div class="space-y-3 p-4">
            {{-- Live / polling indicator --}}
            <div x-data="liveIndicator" class="flex items-center gap-2 rounded-xl bg-slate-100/80 px-3 py-2 text-xs text-slate-600 dark:bg-white/[0.04] dark:text-slate-400">
                <span class="relative flex size-2">
                    <span class="absolute inline-flex size-full animate-ping rounded-full opacity-60"
                          :class="state === 'live' ? 'bg-emerald-400' : 'bg-amber-400'"></span>
                    <span class="relative inline-flex size-2 rounded-full" :class="state === 'live' ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                </span>
                <span x-text="label">{{ __('Auto-refresh') }}</span>
            </div>

            <div @class([
                'flex items-center gap-3 rounded-xl border p-2.5 transition',
                'border-emerald-500/40 bg-emerald-500/[0.04]' => request()->routeIs('account.profile'),
                'border-slate-200/80 dark:border-white/[0.06]' => ! request()->routeIs('account.profile'),
            ])>
                <a href="{{ route('account.profile') }}" class="flex min-w-0 flex-1 items-center gap-3" title="{{ __('Profile') }}">
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-slate-200 to-slate-300 text-sm font-bold text-slate-700 dark:from-white/10 dark:to-white/5 dark:text-slate-200">
                        {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-sm font-semibold text-slate-900 dark:text-white rtl:text-right" dir="auto">{{ auth()->user()->name }}</div>
                        <div class="truncate text-xs text-slate-500 rtl:text-right" dir="ltr">{{ auth()->user()->email }}</div>
                    </div>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex size-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-rose-600 dark:hover:bg-white/[0.06]"
                            title="{{ __('Sign out') }}" aria-label="{{ __('Sign out') }}">
                        <i class="bi bi-box-arrow-right rtl:rotate-180"></i>
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <button type="button" class="btn btn-ghost btn-sm" @click="$store.theme.toggle()" title="{{ __('Theme') }}">
                    <i class="bi bi-moon-stars dark:hidden"></i><i class="bi bi-sun hidden dark:inline"></i>
                    <span class="dark:hidden">{{ __('Dark') }}</span><span class="hidden dark:inline">{{ __('Light') }}</span>
                </button>
                <x-locale-switch />
            </div>
        </div>
    </aside>

    <main class="lg:ps-64">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-10 lg:py-10">
            {{ $slot }}
        </div>
    </main>

    @include('partials.toasts')
    @include('partials.scripts')
    @livewireScripts
</body>
</html>
