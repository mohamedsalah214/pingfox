<div>
    <div class="d-flex align-items-center mb-3">
        <div class="me-auto">
            <h1 class="h5 fw-bold mb-0">صفحات الحالة</h1>
            <p class="text-secondary small mb-0">صفحات عامة تقدر تديها لعملائك يشوفوا منها حالة الخدمات.</p>
        </div>
        <a href="{{ route('status-pages.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> صفحة جديدة</a>
    </div>

    <div class="row g-3">
        @forelse ($pages as $page)
            <div class="col-md-6 col-lg-4" wire:key="page-{{ $page->id }}">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-start gap-2 mb-2">
                            <h2 class="h6 fw-bold mb-0 me-auto">{{ $page->title }}</h2>
                            @if ($page->is_published)
                                <span class="badge text-bg-success">منشورة</span>
                            @else
                                <span class="badge text-bg-secondary">مخفية</span>
                            @endif
                        </div>
                        <div class="small text-secondary ltr text-end mb-2">/status/{{ $page->slug }}</div>
                        <div class="small text-secondary">{{ $page->monitors_count }} مراقب</div>
                    </div>
                    <div class="card-footer bg-transparent d-flex gap-2">
                        <a href="{{ route('status-page.show', $page->slug) }}" target="_blank" rel="noopener" class="btn btn-sm btn-light border">
                            <i class="bi bi-box-arrow-up-left"></i> فتح
                        </a>
                        <a href="{{ route('status-pages.edit', $page) }}" class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i> تعديل</a>
                        <button class="btn btn-sm btn-outline-danger ms-auto" wire:click="delete({{ $page->id }})"
                                wire:confirm="حذف صفحة «{{ $page->title }}»؟">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card text-center py-5">
                    <div class="display-6 text-secondary mb-2"><i class="bi bi-window-sidebar"></i></div>
                    <p class="fw-semibold mb-1">مفيش صفحات حالة</p>
                    <p class="text-secondary small mb-3">اعمل صفحة لكل عميل فيها الخدمات اللي تخصه.</p>
                    <div><a href="{{ route('status-pages.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> صفحة جديدة</a></div>
                </div>
            </div>
        @endforelse
    </div>
</div>
