<div wire:poll.15s>
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">المراقبات</a></li>
            <li class="breadcrumb-item active">{{ $monitor->name }}</li>
        </ol>
    </nav>

    {{-- Header --}}
    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
        <span class="status-dot {{ $monitor->status->value }}" style="width: 14px; height: 14px;"></span>
        <div class="min-w-0 flex-grow-1">
            <h1 class="h4 fw-bold mb-1">{{ $monitor->name }}</h1>
            <div class="text-secondary small d-flex flex-wrap align-items-center gap-2">
                <x-status-badge :status="$monitor->status" />
                <span><i class="bi {{ $monitor->type->icon() }}"></i> {{ $monitor->type->label() }}</span>
                <span>·</span>
                @if ($monitor->usesUrl())
                    <a href="{{ $monitor->url }}" target="_blank" rel="noopener" class="ltr text-truncate d-inline-block text-truncate-target">{{ $monitor->target }}</a>
                @else
                    <span class="ltr">{{ $monitor->target }}</span>
                @endif
                <span>·</span>
                <span>كل {{ $monitor->interval_seconds }} ثانية</span>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            @if ($monitor->is_active)
                <button class="btn btn-primary btn-sm" wire:click="checkNow" wire:loading.attr="disabled" wire:target="checkNow">
                    <span wire:loading.remove wire:target="checkNow"><i class="bi bi-lightning-charge"></i> افحص الآن</span>
                    <span wire:loading wire:target="checkNow"><span class="spinner-border spinner-border-sm"></span> جارِ الفحص</span>
                </button>
            @endif
            <button class="btn btn-light border btn-sm" wire:click="toggle">
                @if ($monitor->is_active)
                    <i class="bi bi-pause"></i> إيقاف مؤقت
                @else
                    <i class="bi bi-play"></i> استئناف
                @endif
            </button>
            <a href="{{ route('monitors.edit', $monitor) }}" class="btn btn-light border btn-sm"><i class="bi bi-pencil"></i> تعديل</a>
            <button class="btn btn-outline-danger btn-sm" wire:click="delete"
                    wire:confirm="حذف «{{ $monitor->name }}» وكل سجل الفحوصات بتاعه؟">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    </div>

    @if ($monitor->status->value === 'down' && $monitor->last_message)
        <div class="alert alert-danger d-flex gap-2 align-items-start">
            <i class="bi bi-exclamation-octagon-fill mt-1"></i>
            <div>
                <div class="fw-semibold">الخدمة لا تستجيب منذ {{ $monitor->status_changed_at?->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE) }}</div>
                <div class="small">{{ $monitor->last_message }}</div>
            </div>
        </div>
    @endif

    {{-- Numbers --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg">
            <div class="card h-100"><div class="card-body">
                <div class="text-secondary small mb-1">آخر زمن استجابة</div>
                <div class="fs-4 fw-bold ltr">{{ $monitor->last_response_time_ms !== null ? $monitor->last_response_time_ms.'ms' : '—' }}</div>
                <div class="small text-secondary">{{ $monitor->last_checked_at?->diffForHumans() ?? 'لم يُفحص بعد' }}</div>
            </div></div>
        </div>
        @foreach ($uptime as $label => $value)
            <div class="col-6 col-lg">
                <div class="card h-100"><div class="card-body">
                    <div class="text-secondary small mb-1">التوفر · {{ $label }}</div>
                    <div class="fs-4"><x-uptime :value="$value" /></div>
                </div></div>
            </div>
        @endforeach
        @if ($monitor->isHttps())
            @php $sslDays = $monitor->sslDaysLeft(); @endphp
            <div class="col-6 col-lg">
                <div class="card h-100"><div class="card-body">
                    <div class="text-secondary small mb-1">شهادة SSL</div>
                    @if ($sslDays === null)
                        <div class="fs-4 fw-bold text-secondary">—</div>
                    @else
                        <div @class(['fs-4 fw-bold', 'text-danger' => $sslDays <= $monitor->ssl_alert_days, 'text-success' => $sslDays > $monitor->ssl_alert_days])>
                            {{ $sslDays < 0 ? 'منتهية' : $sslDays.' يوم' }}
                        </div>
                        <div class="small text-secondary ltr text-end">{{ $monitor->ssl_expires_at->format('Y-m-d') }}</div>
                    @endif
                </div></div>
            </div>
        @endif
    </div>

    {{-- Response time chart --}}
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center">
            <span class="fw-semibold me-auto">زمن الاستجابة</span>
            <div class="btn-group btn-group-sm" role="group">
                @foreach ($ranges as $key => $item)
                    <button type="button" wire:click="setRange('{{ $key }}')"
                            @class(['btn', 'btn-primary' => $range === $key, 'btn-light border' => $range !== $key])>{{ $item['label'] }}</button>
                @endforeach
            </div>
        </div>
        <div class="card-body">
            <div wire:ignore x-data="responseChart(@js($chart))" @chart-data.window="update($event.detail.chart)" style="height: 260px;">
                <canvas x-ref="canvas"></canvas>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Incidents --}}
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header fw-semibold">الحوادث</div>
                <div class="list-group list-group-flush">
                    @forelse ($incidents as $incident)
                        <div class="list-group-item px-3 py-2">
                            <div class="d-flex align-items-center gap-2">
                                @if ($incident->isOpen())
                                    <span class="badge text-bg-danger">مستمرة</span>
                                @else
                                    <span class="badge text-bg-success">انتهت</span>
                                @endif
                                <span class="small text-secondary ltr">{{ $incident->started_at->format('Y-m-d H:i') }}</span>
                                <span class="small ms-auto">{{ $incident->duration_label }}</span>
                            </div>
                            @if ($incident->reason)
                                <div class="small text-secondary mt-1">{{ $incident->reason }}</div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center text-secondary py-4 small">
                            <i class="bi bi-emoji-smile fs-4 d-block mb-1"></i> مفيش حوادث مسجلة
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Heartbeats --}}
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header fw-semibold">سجل الفحوصات</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th class="ps-3">الحالة</th>
                                <th>الوقت</th>
                                <th>الاستجابة</th>
                                <th>الرسالة</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @forelse ($heartbeats as $beat)
                                <tr wire:key="beat-{{ $beat->id }}">
                                    <td class="ps-3">
                                        @if ($beat->is_up)
                                            <i class="bi bi-check-circle-fill text-success"></i>
                                        @else
                                            <i class="bi bi-x-circle-fill text-danger"></i>
                                        @endif
                                    </td>
                                    <td class="ltr text-end text-nowrap">{{ $beat->checked_at->format('m-d H:i:s') }}</td>
                                    <td class="ltr text-end">{{ $beat->response_time_ms !== null ? $beat->response_time_ms.'ms' : '—' }}</td>
                                    <td class="text-truncate" style="max-width: 260px;" title="{{ $beat->message }}">{{ $beat->message ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-secondary py-4">لسه مفيش فحوصات</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($heartbeats->hasPages())
                    <div class="card-footer bg-transparent">{{ $heartbeats->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</div>

