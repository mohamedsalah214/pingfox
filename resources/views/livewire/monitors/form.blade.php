<div>
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">المراقبات</a></li>
            @if ($monitor)
                <li class="breadcrumb-item"><a href="{{ route('monitors.show', $monitor) }}">{{ $monitor->name }}</a></li>
                <li class="breadcrumb-item active">تعديل</li>
            @else
                <li class="breadcrumb-item active">مراقب جديد</li>
            @endif
        </ol>
    </nav>

    <form wire:submit="save" novalidate>
        <div class="row g-4">
            <div class="col-lg-8">
                {{-- What to monitor --}}
                <div class="card mb-4">
                    <div class="card-header fw-semibold">ماذا تريد أن تراقب؟</div>
                    <div class="card-body">
                        <div class="row g-2 mb-3">
                            @foreach ($typeOptions as $value => $label)
                                <div class="col-6 col-md-3">
                                    <input type="radio" class="btn-check" id="type-{{ $value }}" value="{{ $value }}" wire:model.live="type">
                                    <label class="btn btn-outline-secondary w-100 py-2" for="type-{{ $value }}">
                                        <i class="bi {{ \App\Enums\MonitorType::from($value)->icon() }} d-block fs-5 mb-1"></i>
                                        <span class="small">{{ $label }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="name">الاسم</label>
                            <input type="text" id="name" class="form-control @error('name') is-invalid @enderror"
                                   wire:model="name" placeholder="مثال: موقع الشركة">
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        @if ($usesUrl)
                            <div class="mb-3">
                                <label class="form-label" for="url">الرابط</label>
                                <input type="url" id="url" class="form-control ltr @error('url') is-invalid @enderror"
                                       wire:model="url" placeholder="https://example.com">
                                @error('url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        @else
                            <div class="row g-3 mb-3">
                                <div class="{{ $type === 'port' ? 'col-md-8' : 'col-12' }}">
                                    <label class="form-label" for="host">الخادم (اسم نطاق أو IP)</label>
                                    <input type="text" id="host" class="form-control ltr @error('host') is-invalid @enderror"
                                           wire:model="host" placeholder="example.com أو 192.168.1.10">
                                    @error('host') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                @if ($type === 'port')
                                    <div class="col-md-4">
                                        <label class="form-label" for="port">المنفذ</label>
                                        <input type="number" id="port" class="form-control ltr @error('port') is-invalid @enderror"
                                               wire:model="port" placeholder="443" min="1" max="65535">
                                        @error('port') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if ($type === 'keyword')
                            <div class="mb-3">
                                <label class="form-label" for="keyword">الكلمة</label>
                                <input type="text" id="keyword" class="form-control @error('keyword') is-invalid @enderror"
                                       wire:model="keyword" placeholder="مثال: تسجيل الدخول">
                                @error('keyword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="keyword_should_exist" wire:model="keyword_should_exist">
                                <label class="form-check-label" for="keyword_should_exist">لازم الكلمة تكون موجودة في الصفحة</label>
                                <div class="form-text">ألغِ التفعيل لو عايز تنبيه لما الكلمة <strong>تظهر</strong> (مثلًا «Error» أو «Maintenance»).</div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Check settings --}}
                <div class="card">
                    <div class="card-header fw-semibold">إعدادات الفحص</div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="interval_seconds">الفحص كل</label>
                                <div class="input-group">
                                    <input type="number" id="interval_seconds" class="form-control ltr @error('interval_seconds') is-invalid @enderror"
                                           wire:model="interval_seconds" min="{{ config('raqib.min_interval_seconds') }}">
                                    <span class="input-group-text">ثانية</span>
                                    @error('interval_seconds') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="timeout_seconds">مهلة الانتظار</label>
                                <div class="input-group">
                                    <input type="number" id="timeout_seconds" class="form-control ltr @error('timeout_seconds') is-invalid @enderror"
                                           wire:model="timeout_seconds" min="1" max="60">
                                    <span class="input-group-text">ثانية</span>
                                    @error('timeout_seconds') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="retries">محاولات قبل التنبيه</label>
                                <input type="number" id="retries" class="form-control ltr @error('retries') is-invalid @enderror"
                                       wire:model="retries" min="0" max="10">
                                @error('retries') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text">عدد مرات الفشل المسموح بيها قبل ما تعتبر الخدمة معطّلة.</div>
                            </div>

                            @if ($usesUrl)
                                @if ($type === 'http')
                                    <div class="col-md-4">
                                        <label class="form-label" for="method">طريقة الطلب</label>
                                        <select id="method" class="form-select ltr" wire:model="method">
                                            <option value="GET">GET</option>
                                            <option value="HEAD">HEAD</option>
                                            <option value="POST">POST</option>
                                        </select>
                                    </div>
                                @endif
                                <div class="col-md-4">
                                    <label class="form-label" for="accepted_status_codes">أكواد الاستجابة المقبولة</label>
                                    <input type="text" id="accepted_status_codes" class="form-control ltr @error('accepted_status_codes') is-invalid @enderror"
                                           wire:model="accepted_status_codes" placeholder="200-399">
                                    @error('accepted_status_codes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">مثال: <span class="ltr">200-299,301</span></div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="ssl_alert_days">تنبيه قبل انتهاء SSL بـ</label>
                                    <div class="input-group">
                                        <input type="number" id="ssl_alert_days" class="form-control ltr @error('ssl_alert_days') is-invalid @enderror"
                                               wire:model="ssl_alert_days" min="0" max="365">
                                        <span class="input-group-text">يوم</span>
                                        @error('ssl_alert_days') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="form-text">0 لإيقاف تنبيه الشهادة.</div>
                                </div>
                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" id="verify_ssl" wire:model="verify_ssl">
                                        <label class="form-check-label" for="verify_ssl">التحقق من صحة شهادة SSL</label>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                {{-- Alerts --}}
                <div class="card mb-4">
                    <div class="card-header fw-semibold">قنوات التنبيه</div>
                    <div class="card-body">
                        @forelse ($availableChannels as $channel)
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="channel-{{ $channel->id }}" value="{{ $channel->id }}" wire:model="channels">
                                <label class="form-check-label" for="channel-{{ $channel->id }}">
                                    <i class="bi {{ $channel->type->icon() }} text-secondary"></i> {{ $channel->name }}
                                    @if ($channel->is_default) <span class="badge text-bg-light border">افتراضية</span> @endif
                                    @unless ($channel->is_active) <span class="badge text-bg-warning">موقوفة</span> @endunless
                                </label>
                            </div>
                        @empty
                            <p class="text-secondary small mb-2">مفيش قنوات تنبيه لسه.</p>
                            <a href="{{ route('channels.create') }}" class="btn btn-sm btn-outline-primary">إضافة قناة</a>
                        @endforelse
                        @if ($availableChannels->isNotEmpty())
                            <div class="form-text">لو مختارتش أي قناة، هتتبعت التنبيهات على القنوات الافتراضية.</div>
                        @endif
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_active" wire:model="is_active">
                            <label class="form-check-label" for="is_active">المراقبة مفعّلة</label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100" wire:loading.attr="disabled" wire:target="save">
                            <span wire:loading.remove wire:target="save"><i class="bi bi-check-lg"></i> حفظ</span>
                            <span wire:loading wire:target="save" class="spinner-border spinner-border-sm"></span>
                        </button>
                        <a href="{{ $monitor ? route('monitors.show', $monitor) : route('dashboard') }}" class="btn btn-link w-100 mt-1 text-secondary">إلغاء</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
