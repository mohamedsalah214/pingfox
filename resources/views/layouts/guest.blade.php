<!DOCTYPE html>
<html @include('partials.html-attributes')>
<head>
    @include('partials.head')
    @livewireStyles
</head>
<body class="relative min-h-screen overflow-x-hidden">
    {{-- Background: grid + glow --}}
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10">
        <div class="absolute inset-0 bg-[linear-gradient(to_right,rgba(100,116,139,.08)_1px,transparent_1px),linear-gradient(to_bottom,rgba(100,116,139,.08)_1px,transparent_1px)] bg-[size:44px_44px] [mask-image:radial-gradient(ellipse_at_center,black_30%,transparent_75%)]"></div>
        <div class="absolute left-1/2 top-0 h-[480px] w-[780px] -translate-x-1/2 rounded-full bg-emerald-500/20 blur-[120px] dark:bg-emerald-500/15"></div>
    </div>

    <div class="fixed end-4 top-4 flex gap-2">
        <x-locale-switch />
        <button type="button" class="btn btn-ghost btn-sm btn-icon" x-data @click="$store.theme.toggle()" aria-label="{{ __('Theme') }}">
            <i class="bi bi-moon-stars dark:hidden"></i><i class="bi bi-sun hidden dark:inline"></i>
        </button>
    </div>

    <main class="flex min-h-screen items-center justify-center px-4 py-12">
        <div class="w-full max-w-md">
            <div class="mb-8 flex flex-col items-center text-center">
                <x-logo size="size-14" class="mb-4 rounded-2xl" />
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ $heading ?? __('Pingfox') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $subheading ?? __('Real-time uptime monitoring for your sites and servers') }}</p>
            </div>

            {{ $slot }}
        </div>
    </main>

    @include('partials.scripts')
    @livewireScripts
</body>
</html>
