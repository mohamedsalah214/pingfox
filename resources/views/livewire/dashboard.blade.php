<div wire:poll.10s>
    {{-- Stats --}}
    <div class="row g-3 mb-4">
        @foreach ([
            ['label' => 'يعمل', 'value' => $stats['up'], 'icon' => 'bi-check-circle', 'class' => 'bg-success-subtle text-success'],
            ['label' => 'معطّل', 'value' => $stats['down'], 'icon' => 'bi-x-octagon', 'class' => 'bg-danger-subtle text-danger'],
            ['label' => 'متوقف / بانتظار الفحص', 'value' => $stats['paused'], 'icon' => 'bi-pause-circle', 'class' => 'bg-warning-subtle text-warning'],
            ['label' => 'حوادث مفتوحة', 'value' => $stats['incidents'], 'icon' => 'bi-exclamation-triangle', 'class' => 'bg-secondary-subtle text-secondary'],
        ] as $card)
            <div class="col-6 col-lg-3">
                <div class="card stat-card h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="stat-icon {{ $card['class'] }}"><i class="bi {{ $card['icon'] }}"></i></span>
                        <div>
                            <div class="stat-value">{{ $card['value'] }}</div>
                            <div class="text-secondary small">{{ $card['label'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Monitors --}}
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center gap-2">
            <h1 class="h6 fw-bold mb-0 me-auto">
                المراقبات <span class="badge text-bg-light border ms-1">{{ $stats['total'] }}</span>
            </h1>

            <div class="position-relative">
                <i class="bi bi-search position-absolute top-50 translate-middle-y text-secondary" style="right: 10px;"></i>
                <input type="search" class="form-control form-control-sm" style="padding-right: 2rem; width: 220px;"
                       placeholder="بحث بالاسم أو الرابط…" wire:model.live.debounce.300ms="search">
            </div>

            <select class="form-select form-select-sm w-auto" wire:model.live="status">
                <option value="">كل الحالات</option>
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>

            <a href="{{ route('monitors.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> مراقب جديد
            </a>
        </div>

        @forelse ($monitors as $monitor)
            <div class="monitor-row px-3 py-3 d-flex flex-wrap align-items-center gap-3" wire:key="monitor-{{ $monitor->id }}">
                <span class="status-dot {{ $monitor->status->value }}"></span>

                <div class="min-w-0 flex-grow-1" style="flex-basis: 220px;">
                    <a href="{{ route('monitors.show', $monitor) }}" class="fw-semibold text-body text-decoration-none">
                        {{ $monitor->name }}
                    </a>
                    <div class="small text-secondary d-flex align-items-center gap-2">
                        <i class="bi {{ $monitor->type->icon() }}"></i>
                        <span class="ltr text-truncate d-inline-block text-truncate-target">{{ $monitor->target }}</span>
                    </div>
                </div>

                <div class="beats d-none d-md-flex" title="آخر الفحوصات">
                    @php $beats = $monitor->heartbeats->reverse(); @endphp
                    @for ($i = $beats->count(); $i < 30; $i++)
                        <span class="beat"></span>
                    @endfor
                    @foreach ($beats as $beat)
                        <span class="beat {{ $beat->is_up ? 'up' : 'down' }}"
                              title="{{ $beat->checked_at->format('H:i:s') }} — {{ $beat->is_up ? ($beat->response_time_ms.'ms') : $beat->message }}"></span>
                    @endforeach
                </div>

                <div class="text-center" style="width: 80px;">
                    <x-uptime :value="$monitor->uptimeFromCounts()" />
                    <div class="small text-secondary">24 ساعة</div>
                </div>

                <div class="text-center" style="width: 80px;">
                    @if ($monitor->last_response_time_ms !== null && $monitor->status->value === 'up')
                        <span class="fw-semibold ltr">{{ $monitor->last_response_time_ms }}ms</span>
                    @else
                        <span class="text-secondary">—</span>
                    @endif
                    <div class="small text-secondary">الاستجابة</div>
                </div>

                <x-status-badge :status="$monitor->status" style="min-width: 110px;" class="justify-content-center" />

                {{-- wire:ignore.self keeps an open menu open while the list polls. --}}
                <div class="dropdown" wire:ignore.self>
                    <button class="btn btn-sm btn-light border" data-bs-toggle="dropdown" aria-label="إجراءات" wire:ignore.self>
                        <i class="bi bi-three-dots"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" wire:ignore.self>
                        @if ($monitor->is_active)
                            <li>
                                <button class="dropdown-item" wire:click="checkNow({{ $monitor->id }})">
                                    <i class="bi bi-lightning-charge me-1"></i> افحص الآن
                                </button>
                            </li>
                        @endif
                        <li>
                            <button class="dropdown-item" wire:click="toggle({{ $monitor->id }})">
                                @if ($monitor->is_active)
                                    <i class="bi bi-pause me-1"></i> إيقاف مؤقت
                                @else
                                    <i class="bi bi-play me-1"></i> استئناف
                                @endif
                            </button>
                        </li>
                        <li><a class="dropdown-item" href="{{ route('monitors.edit', $monitor) }}"><i class="bi bi-pencil me-1"></i> تعديل</a></li>
                    </ul>
                </div>
            </div>
        @empty
            <div class="text-center py-5">
                <div class="display-6 text-secondary mb-2"><i class="bi bi-display"></i></div>
                @if ($search !== '' || $status !== '')
                    <p class="text-secondary mb-0">مفيش نتائج مطابقة للبحث.</p>
                @else
                    <p class="fw-semibold mb-1">لسه مفيش مراقبات</p>
                    <p class="text-secondary small mb-3">ضيف أول موقع أو خادم عايز تراقبه.</p>
                    <a href="{{ route('monitors.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> مراقب جديد</a>
                @endif
            </div>
        @endforelse
    </div>

    <div wire:loading.delay wire:target="checkNow" class="toast-stack">
        <div class="alert alert-light border shadow-sm py-2 mb-0">
            <span class="spinner-border spinner-border-sm me-1"></span> جارِ الفحص…
        </div>
    </div>
</div>
