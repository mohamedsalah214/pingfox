<div>
    <div class="mb-8 flex flex-wrap items-end gap-4">
        <div class="me-auto">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">قنوات التنبيه</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">الأماكن اللي هتوصلك عليها التنبيهات لما خدمة توقع أو ترجع.</p>
        </div>
        <a href="{{ route('channels.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> قناة جديدة</a>
    </div>

    @if ($channels->isEmpty())
        <div class="panel flex flex-col items-center px-6 py-16 text-center">
            <span class="mb-4 inline-flex size-16 items-center justify-center rounded-2xl bg-gradient-to-br from-sky-500/20 to-violet-500/10 text-3xl text-sky-600 dark:text-sky-400"><i class="bi bi-bell"></i></span>
            <p class="text-lg font-semibold text-slate-900 dark:text-white">مفيش قنوات تنبيه</p>
            <p class="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">ضيف تيليجرام أو إيميل أو Webhook عشان توصلك التنبيهات أول ما حاجة تقع.</p>
            <a href="{{ route('channels.create') }}" class="btn btn-primary mt-6"><i class="bi bi-plus-lg"></i> قناة جديدة</a>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($channels as $channel)
                <div wire:key="channel-{{ $channel->id }}" @class(['panel flex flex-col p-5', 'opacity-60' => ! $channel->is_active])>
                    <div class="flex items-start gap-3">
                        <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-2xl text-xl {{ $channel->type->tileClass() }}">
                            <i class="bi {{ $channel->type->icon() }}"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="truncate font-semibold text-slate-900 dark:text-white">{{ $channel->name }}</div>
                            <div class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $channel->type->label() }}</div>
                        </div>
                        <x-toggle wire:click="toggle({{ $channel->id }})" :checked="$channel->is_active" label="" id="active-{{ $channel->id }}" />
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($channel->is_default)
                            <span class="chip bg-emerald-500/10 text-emerald-700 dark:text-emerald-300"><i class="bi bi-star-fill text-[10px]"></i> افتراضية</span>
                        @endif
                        <span class="chip chip-muted">{{ $channel->monitors_count }} مراقب</span>
                    </div>

                    <div class="mt-5 flex gap-2 border-t border-slate-100 pt-4 dark:border-white/[0.06]">
                        <button type="button" class="btn btn-ghost btn-sm flex-1" wire:click="sendTest({{ $channel->id }})"
                                wire:loading.attr="disabled" wire:target="sendTest({{ $channel->id }})">
                            <i class="bi bi-send" wire:loading.remove wire:target="sendTest({{ $channel->id }})"></i>
                            <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="sendTest({{ $channel->id }})"></i>
                            رسالة تجربة
                        </button>
                        <a href="{{ route('channels.edit', $channel) }}" class="btn btn-ghost btn-sm" aria-label="تعديل"><i class="bi bi-pencil"></i></a>
                        <button type="button" class="btn btn-danger btn-sm" aria-label="حذف"
                                wire:click="delete({{ $channel->id }})" wire:confirm="حذف قناة «{{ $channel->name }}»؟">
                            <i class="bi bi-trash3"></i>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
