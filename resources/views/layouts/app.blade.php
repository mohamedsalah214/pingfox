<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    @include('partials.head')
    @livewireStyles
</head>
<body class="min-h-screen" x-data="{ menu: false }">
    {{-- Ambient glow --}}
    <div aria-hidden="true" class="pointer-events-none fixed inset-x-0 top-0 -z-10 h-[420px] bg-[radial-gradient(60%_60%_at_70%_0%,rgba(16,185,129,.10),transparent_70%)] dark:bg-[radial-gradient(60%_60%_at_70%_0%,rgba(16,185,129,.16),transparent_70%)]"></div>

    {{-- Mobile top bar --}}
    <header class="sticky top-0 z-30 flex items-center gap-3 border-b border-slate-200/70 bg-white/80 px-4 py-3 backdrop-blur lg:hidden dark:border-white/[0.06] dark:bg-ink-950/80">
        <button type="button" class="btn btn-ghost btn-icon" @click="menu = true" aria-label="القائمة"><i class="bi bi-list text-lg"></i></button>
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-bold"><x-logo size="size-7" /> رقيب</a>
    </header>

    {{-- Sidebar --}}
    <div x-show="menu" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm lg:hidden" @click="menu = false"></div>

    <aside class="fixed inset-y-0 start-0 z-50 flex w-72 flex-col border-e border-slate-200/70 bg-white/90 backdrop-blur-xl translate-x-full transition-transform duration-300 lg:z-20 lg:w-64 lg:translate-x-0 dark:border-white/[0.06] dark:bg-ink-900/80"
           :class="menu && '!translate-x-0'">
        <div class="flex items-center gap-3 px-5 pb-4 pt-6">
            <x-logo />
            <div>
                <div class="text-lg font-bold leading-5 text-slate-900 dark:text-white">رقيب</div>
                <div class="text-xs text-slate-500 dark:text-slate-400">مراقبة الخدمات</div>
            </div>
            <button type="button" class="ms-auto text-slate-400 lg:hidden" @click="menu = false" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button>
        </div>

        <nav class="flex-1 space-y-1 px-3 py-2">
            <a href="{{ route('dashboard') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('dashboard', 'monitors.*')])>
                <i class="bi bi-grid-1x2"></i> المراقبات
            </a>
            <a href="{{ route('channels.index') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('channels.*')])>
                <i class="bi bi-bell"></i> قنوات التنبيه
            </a>
            <a href="{{ route('status-pages.index') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('status-pages.*')])>
                <i class="bi bi-broadcast-pin"></i> صفحات الحالة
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
                <span x-text="label"></span>
            </div>

            <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 p-2.5 dark:border-white/[0.06]">
                <span class="inline-flex size-9 items-center justify-center rounded-full bg-gradient-to-br from-slate-200 to-slate-300 text-sm font-bold text-slate-700 dark:from-white/10 dark:to-white/5 dark:text-slate-200">
                    {{ mb_substr(auth()->user()->name, 0, 1) }}
                </span>
                <div class="min-w-0 flex-1">
                    <div class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ auth()->user()->name }}</div>
                    <div class="ltr truncate text-end text-xs text-slate-500">{{ auth()->user()->email }}</div>
                </div>
            </div>

            <div class="flex gap-2">
                <button type="button" class="btn btn-ghost btn-sm flex-1" @click="$store.theme.toggle()">
                    <i class="bi bi-moon-stars dark:hidden"></i><i class="bi bi-sun hidden dark:inline"></i>
                    <span class="dark:hidden">الوضع الداكن</span><span class="hidden dark:inline">الوضع الفاتح</span>
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm" title="تسجيل الخروج" aria-label="تسجيل الخروج">
                        <i class="bi bi-box-arrow-left"></i>
                    </button>
                </form>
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
