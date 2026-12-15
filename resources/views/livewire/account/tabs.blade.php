{{-- Profile | Security --}}
<div class="mb-8 inline-flex rounded-xl border border-slate-200 bg-white p-1 dark:border-white/[0.07] dark:bg-white/[0.03]">
    @foreach ([
        'account.profile' => ['bi-person', __('Profile')],
        'account.security' => ['bi-shield-lock', __('Security')],
    ] as $route => [$icon, $label])
        <a href="{{ route($route) }}" @class([
            'inline-flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-sm font-semibold transition',
            'bg-slate-900 text-white shadow dark:bg-white dark:text-slate-900' => request()->routeIs($route),
            'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' => ! request()->routeIs($route),
        ])><i class="bi {{ $icon }}"></i> {{ $label }}</a>
    @endforeach
</div>
