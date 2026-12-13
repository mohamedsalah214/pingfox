@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3" role="navigation" aria-label="التنقل بين الصفحات">
        <span class="text-xs text-slate-500 dark:text-slate-400">
            صفحة <span class="ltr tabular-nums">{{ $paginator->currentPage() }}</span> من <span class="ltr tabular-nums">{{ $paginator->lastPage() }}</span>
        </span>
        <div class="flex gap-1.5">
            <button type="button" class="btn btn-ghost btn-sm" wire:click="previousPage('{{ $paginator->getPageName() }}')"
                    wire:loading.attr="disabled" @disabled($paginator->onFirstPage())>
                <i class="bi bi-chevron-right"></i> السابق
            </button>
            <button type="button" class="btn btn-ghost btn-sm" wire:click="nextPage('{{ $paginator->getPageName() }}')"
                    wire:loading.attr="disabled" @disabled(! $paginator->hasMorePages())>
                التالي <i class="bi bi-chevron-left"></i>
            </button>
        </div>
    </nav>
@endif
