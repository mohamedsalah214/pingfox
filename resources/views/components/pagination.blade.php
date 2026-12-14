@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3" role="navigation" aria-label="{{ __('Page navigation') }}">
        <span class="text-xs text-slate-500 dark:text-slate-400">
            {{ __('Page :current of :last', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}
        </span>
        <div class="flex gap-1.5">
            <button type="button" class="btn btn-ghost btn-sm" wire:click="previousPage('{{ $paginator->getPageName() }}')"
                    wire:loading.attr="disabled" @disabled($paginator->onFirstPage())>
                <i class="bi bi-chevron-left rtl:rotate-180"></i> {{ __('Previous') }}
            </button>
            <button type="button" class="btn btn-ghost btn-sm" wire:click="nextPage('{{ $paginator->getPageName() }}')"
                    wire:loading.attr="disabled" @disabled(! $paginator->hasMorePages())>
                {{ __('Next') }} <i class="bi bi-chevron-right rtl:rotate-180"></i>
            </button>
        </div>
    </nav>
@endif
