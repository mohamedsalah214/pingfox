<div class="mx-auto max-w-2xl">
    <a href="{{ route('status-pages.index') }}" class="mb-5 inline-flex items-center gap-1.5 text-sm text-slate-500 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
        <i class="bi bi-arrow-right"></i> صفحات الحالة
    </a>

    <h1 class="mb-8 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">
        {{ $page ? 'تعديل صفحة الحالة' : 'صفحة حالة جديدة' }}
    </h1>

    <form wire:submit="save" novalidate class="space-y-6">
        <section class="panel space-y-5 p-6">
            <div>
                <label class="label" for="title">العنوان</label>
                <input type="text" id="title" @class(['input', 'input-invalid' => $errors->has('title')]) wire:model.live.debounce.400ms="title" placeholder="مثال: حالة خدمات شركة النور">
                @error('title') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label" for="slug">الرابط</label>
                <div class="ltr flex">
                    <span class="input-addon rounded-e-none border-e-0">{{ url('/status') }}/</span>
                    <input type="text" id="slug" @class(['input rounded-s-none', 'input-invalid' => $errors->has('slug')]) wire:model="slug" placeholder="al-nour">
                </div>
                @error('slug') <p class="error">{{ $message }}</p> @enderror
                <p class="hint">حروف إنجليزية وأرقام و - بس.</p>
            </div>

            <div>
                <label class="label" for="description">وصف <span class="font-normal text-slate-400">(اختياري)</span></label>
                <textarea id="description" rows="2" @class(['input', 'input-invalid' => $errors->has('description')]) wire:model="description"></textarea>
                @error('description') <p class="error">{{ $message }}</p> @enderror
            </div>
        </section>

        <section class="panel p-6">
            <h2 class="panel-title mb-1">الخدمات الظاهرة</h2>
            <p class="hint mb-4 mt-0"><i class="bi bi-shield-lock"></i> الصفحة العامة بتعرض الاسم والحالة بس — مش الروابط ولا عناوين الخوادم.</p>
            <div class="max-h-80 space-y-2 overflow-y-auto">
                @forelse ($availableMonitors as $item)
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 transition has-checked:border-emerald-500 has-checked:bg-emerald-500/[0.05] dark:border-white/10">
                        <input type="checkbox" value="{{ $item->id }}" wire:model="monitors" class="size-4 accent-emerald-500">
                        <i class="bi {{ $item->type->icon() }} text-slate-400"></i>
                        <span class="text-sm font-medium">{{ $item->name }}</span>
                        <span class="ltr ms-auto truncate text-xs text-slate-400">{{ $item->target }}</span>
                    </label>
                @empty
                    <p class="text-sm text-slate-500">لسه مفيش مراقبات. <a href="{{ route('monitors.create') }}" class="font-medium text-emerald-600">ضيف مراقب</a></p>
                @endforelse
            </div>
        </section>

        <section class="panel p-6">
            <x-toggle wire:model="is_published" label="منشورة للعامة" hint="لو مقفولة، الرابط هيرجّع 404." />
        </section>

        <div class="flex gap-3">
            <button type="submit" class="btn btn-primary px-8" wire:loading.attr="disabled" wire:target="save">
                <i class="bi bi-check2-circle"></i> حفظ
            </button>
            <a href="{{ route('status-pages.index') }}" class="btn text-slate-500 hover:text-slate-800 dark:hover:text-white">إلغاء</a>
        </div>
    </form>
</div>
