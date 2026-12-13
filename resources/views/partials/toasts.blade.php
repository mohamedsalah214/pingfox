{{-- Toasts: `$this->dispatch('toast', ...)` or flashed into the session before a redirect. --}}
<div class="pointer-events-none fixed bottom-4 end-4 z-50 flex w-[min(380px,calc(100vw-2rem))] flex-col gap-2"
     x-data="toaster(@js(session('toast')))" @toast.window="add($event.detail)">
    <template x-for="item in items" :key="item.id">
        <div class="pointer-events-auto flex items-start gap-3 rounded-2xl border bg-white/95 p-3.5 text-sm shadow-xl shadow-slate-900/10 backdrop-blur dark:bg-ink-800/95 dark:shadow-black/40"
             :class="{
                'border-emerald-500/30': item.type === 'success',
                'border-rose-500/30': item.type === 'danger',
                'border-sky-500/30': item.type === 'info',
             }"
             x-transition:enter="transition duration-300 ease-out"
             x-transition:enter-start="translate-y-3 opacity-0"
             x-transition:leave="transition duration-200 ease-in"
             x-transition:leave-end="opacity-0">
            <span class="mt-0.5 inline-flex size-6 shrink-0 items-center justify-center rounded-full"
                  :class="{
                    'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400': item.type === 'success',
                    'bg-rose-500/15 text-rose-600 dark:text-rose-400': item.type === 'danger',
                    'bg-sky-500/15 text-sky-600 dark:text-sky-400': item.type === 'info',
                  }">
                <i class="bi text-xs" :class="item.type === 'danger' ? 'bi-exclamation-lg' : (item.type === 'info' ? 'bi-info-lg' : 'bi-check-lg')"></i>
            </span>
            <p class="flex-1 leading-6 text-slate-700 dark:text-slate-200" x-text="item.message"></p>
            <button type="button" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200" @click="remove(item.id)" aria-label="{{ __('Close') }}">
                <i class="bi bi-x-lg text-xs"></i>
            </button>
        </div>
    </template>
</div>
