<div>
    <div class="mb-8 flex flex-wrap items-end gap-4">
        <div class="me-auto">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">{{ __('Status pages') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Public pages your clients can check to see the state of their services.') }}</p>
        </div>
        <a href="{{ route('status-pages.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('New page') }}</a>
    </div>

    @if ($pages->isEmpty())
        <div class="panel flex flex-col items-center px-6 py-16 text-center">
            <span class="mb-4 inline-flex size-16 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500/20 to-sky-500/10 text-3xl text-emerald-600 dark:text-emerald-400"><i class="bi bi-broadcast-pin"></i></span>
            <p class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('No status pages') }}</p>
            <p class="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">{{ __('Create one page per client, showing only their services.') }}</p>
            <a href="{{ route('status-pages.create') }}" class="btn btn-primary mt-6"><i class="bi bi-plus-lg"></i> {{ __('New page') }}</a>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($pages as $page)
                @php $link = route('status-page.show', $page->slug); @endphp
                <div wire:key="page-{{ $page->id }}" class="panel flex flex-col p-5">
                    <div class="flex items-start gap-3">
                        <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-500/10 text-xl text-emerald-600 dark:text-emerald-400"><i class="bi bi-window-sidebar"></i></span>
                        <div class="min-w-0 flex-1">
                            <div class="truncate font-semibold text-slate-900 dark:text-white">{{ $page->title }}</div>
                            <div class="mt-0.5 text-xs text-slate-500">{{ trans_choice('{0} No monitors|{1} :count monitor|[2,*] :count monitors', $page->monitors_count) }}</div>
                        </div>
                        @if ($page->is_published)
                            <span class="chip bg-emerald-500/10 text-emerald-700 dark:text-emerald-300"><span class="size-1.5 rounded-full bg-current"></span> {{ __('Published') }}</span>
                        @else
                            <span class="chip chip-muted">{{ __('Hidden') }}</span>
                        @endif
                    </div>

                    <div class="mt-4 flex items-center gap-2 rounded-xl bg-slate-50 px-3 py-2 dark:bg-white/[0.03]" x-data="copyable(@js($link))">
                        <span class="ltr min-w-0 flex-1 truncate text-xs text-slate-500">{{ $link }}</span>
                        <button type="button" class="text-slate-400 hover:text-emerald-600" @click="copy" aria-label="{{ __('Copy link') }}">
                            <i class="bi" :class="copied ? 'bi-check2 text-emerald-500' : 'bi-copy'"></i>
                        </button>
                    </div>

                    <div class="mt-5 flex gap-2 border-t border-slate-100 pt-4 dark:border-white/[0.06]">
                        <a href="{{ $link }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm flex-1"><i class="bi bi-box-arrow-up-right rtl:-scale-x-100"></i> {{ __('Open') }}</a>
                        <a href="{{ route('status-pages.edit', $page) }}" class="btn btn-ghost btn-sm" aria-label="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                        <button type="button" class="btn btn-danger btn-sm" aria-label="{{ __('Delete') }}"
                                wire:click="delete({{ $page->id }})" wire:confirm="{{ __('Delete the status page ":name"?', ['name' => $page->title]) }}">
                            <i class="bi bi-trash3"></i>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
