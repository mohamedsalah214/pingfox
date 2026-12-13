<div class="mx-auto" style="max-width: 720px;">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="{{ route('status-pages.index') }}">صفحات الحالة</a></li>
            <li class="breadcrumb-item active">{{ $page ? $page->title : 'صفحة جديدة' }}</li>
        </ol>
    </nav>

    <form wire:submit="save" novalidate class="card">
        <div class="card-body">
            <div class="mb-3">
                <label class="form-label" for="title">العنوان</label>
                <input type="text" id="title" class="form-control @error('title') is-invalid @enderror"
                       wire:model.live.debounce.400ms="title" placeholder="مثال: حالة خدمات شركة النور">
                @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label" for="slug">الرابط المختصر</label>
                <div class="input-group ltr">
                    <span class="input-group-text small">{{ url('/status') }}/</span>
                    <input type="text" id="slug" class="form-control @error('slug') is-invalid @enderror" wire:model="slug" placeholder="al-nour">
                    @error('slug') <div class="invalid-feedback text-end" dir="rtl">{{ $message }}</div> @enderror
                </div>
                <div class="form-text">حروف إنجليزية وأرقام و - فقط.</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="description">وصف (اختياري)</label>
                <textarea id="description" rows="2" class="form-control @error('description') is-invalid @enderror" wire:model="description"></textarea>
                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <label class="form-label">المراقبات الظاهرة في الصفحة</label>
            <div class="border rounded-3 p-2 mb-3" style="max-height: 280px; overflow-y: auto;">
                @forelse ($availableMonitors as $item)
                    <div class="form-check py-1 px-4">
                        <input class="form-check-input" type="checkbox" id="monitor-{{ $item->id }}" value="{{ $item->id }}" wire:model="monitors">
                        <label class="form-check-label d-flex gap-2" for="monitor-{{ $item->id }}">
                            <span>{{ $item->name }}</span>
                            <span class="text-secondary small ltr text-truncate">{{ $item->target }}</span>
                        </label>
                    </div>
                @empty
                    <p class="text-secondary small mb-0 p-2">لسه مفيش مراقبات. <a href="{{ route('monitors.create') }}">ضيف مراقب</a></p>
                @endforelse
            </div>
            <div class="form-text mb-3"><i class="bi bi-shield-lock"></i> الصفحة العامة بتعرض الأسماء والحالة بس — مش الروابط أو عناوين الخوادم.</div>

            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_published" wire:model="is_published">
                <label class="form-check-label" for="is_published">منشورة للعامة</label>
            </div>
        </div>
        <div class="card-footer bg-transparent d-flex gap-2">
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                <i class="bi bi-check-lg"></i> حفظ
            </button>
            <a href="{{ route('status-pages.index') }}" class="btn btn-link text-secondary">إلغاء</a>
        </div>
    </form>
</div>
