<div>
    <a href="{{ $monitor ? route('monitors.show', $monitor) : route('dashboard') }}" class="mb-5 inline-flex items-center gap-1.5 text-sm text-slate-500 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
        <i class="bi bi-arrow-right"></i> {{ $monitor ? $monitor->name : 'كل المراقبات' }}
    </a>

    <h1 class="mb-8 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">
        {{ $monitor ? 'تعديل المراقب' : 'مراقب جديد' }}
    </h1>

    <form wire:submit="save" novalidate class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Type --}}
            <section class="panel p-6">
                <h2 class="panel-title mb-4">نوع المراقبة</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (\App\Enums\MonitorType::cases() as $option)
                        <label class="choice">
                            <input type="radio" class="sr-only" value="{{ $option->value }}" wire:model.live="type">
                            <span class="flex items-center gap-2.5 text-sm font-semibold text-slate-900 dark:text-white">
                                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-white/[0.06] dark:text-slate-300">
                                    <i class="bi {{ $option->icon() }}"></i>
                                </span>
                                {{ $option->label() }}
                            </span>
                            <span class="text-xs text-slate-500 dark:text-slate-400">{{ $option->description() }}</span>
                        </label>
                    @endforeach
                </div>
            </section>

            {{-- Target --}}
            <section class="panel space-y-5 p-6">
                <h2 class="panel-title">الهدف</h2>

                <div>
                    <label class="label" for="name">الاسم</label>
                    <input type="text" id="name" @class(['input', 'input-invalid' => $errors->has('name')]) wire:model="name" placeholder="مثال: موقع الشركة">
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>

                @if ($usesUrl)
                    <div>
                        <label class="label" for="url">الرابط</label>
                        <input type="url" id="url" @class(['input ltr', 'input-invalid' => $errors->has('url')]) wire:model="url" placeholder="https://example.com">
                        @error('url') <p class="error">{{ $message }}</p> @enderror
                    </div>
                @else
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div @class(['sm:col-span-2' => $type === 'port', 'sm:col-span-3' => $type !== 'port'])>
                            <label class="label" for="host">الخادم</label>
                            <input type="text" id="host" @class(['input ltr', 'input-invalid' => $errors->has('host')]) wire:model="host" placeholder="example.com أو 192.168.1.10">
                            @error('host') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        @if ($type === 'port')
                            <div>
                                <label class="label" for="port">المنفذ</label>
                                <input type="number" id="port" @class(['input ltr', 'input-invalid' => $errors->has('port')]) wire:model="port" placeholder="3306" min="1" max="65535">
                                @error('port') <p class="error">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    </div>
                @endif

                @if ($type === 'keyword')
                    <div>
                        <label class="label" for="keyword">الكلمة</label>
                        <input type="text" id="keyword" @class(['input', 'input-invalid' => $errors->has('keyword')]) wire:model="keyword" placeholder="مثال: تسجيل الدخول">
                        @error('keyword') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <x-toggle wire:model="keyword_should_exist" label="لازم الكلمة تكون موجودة"
                              hint="اقفلها لو عايز تنبيه لما الكلمة تظهر، زي «Error» أو «Maintenance»." />
                @endif
            </section>

            {{-- Settings --}}
            <section class="panel p-6">
                <h2 class="panel-title mb-5">إعدادات الفحص</h2>
                <div class="grid gap-5 sm:grid-cols-3">
                    <div>
                        <label class="label" for="interval_seconds">الفحص كل</label>
                        <div class="flex gap-2">
                            <input type="number" id="interval_seconds" @class(['input ltr', 'input-invalid' => $errors->has('interval_seconds')]) wire:model="interval_seconds" min="{{ config('raqib.min_interval_seconds') }}">
                            <span class="input-addon">ثانية</span>
                        </div>
                        @error('interval_seconds') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="timeout_seconds">مهلة الانتظار</label>
                        <div class="flex gap-2">
                            <input type="number" id="timeout_seconds" @class(['input ltr', 'input-invalid' => $errors->has('timeout_seconds')]) wire:model="timeout_seconds" min="1" max="60">
                            <span class="input-addon">ثانية</span>
                        </div>
                        @error('timeout_seconds') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="retries">محاولات قبل التنبيه</label>
                        <input type="number" id="retries" @class(['input ltr', 'input-invalid' => $errors->has('retries')]) wire:model="retries" min="0" max="10">
                        @error('retries') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    @if ($usesUrl)
                        @if ($type === 'http')
                            <div>
                                <label class="label" for="method">طريقة الطلب</label>
                                <select id="method" class="input ltr" wire:model="method">
                                    <option value="GET">GET</option>
                                    <option value="HEAD">HEAD</option>
                                    <option value="POST">POST</option>
                                </select>
                            </div>
                        @endif
                        <div>
                            <label class="label" for="accepted_status_codes">أكواد مقبولة</label>
                            <input type="text" id="accepted_status_codes" @class(['input ltr', 'input-invalid' => $errors->has('accepted_status_codes')]) wire:model="accepted_status_codes" placeholder="200-399">
                            @error('accepted_status_codes') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="ssl_alert_days">تنبيه SSL قبل</label>
                            <div class="flex gap-2">
                                <input type="number" id="ssl_alert_days" @class(['input ltr', 'input-invalid' => $errors->has('ssl_alert_days')]) wire:model="ssl_alert_days" min="0" max="365">
                                <span class="input-addon">يوم</span>
                            </div>
                            @error('ssl_alert_days') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-3">
                            <x-toggle wire:model="verify_ssl" label="التحقق من صحة شهادة SSL" hint="لو الشهادة منتهية أو غلط، الفحص هيعتبر الخدمة معطّلة." />
                        </div>
                    @endif
                </div>
                <p class="hint mt-5"><i class="bi bi-info-circle"></i> «محاولات قبل التنبيه» = عدد مرات الفشل المتتالية المسموح بيها قبل ما تعتبر الخدمة واقعة.</p>
            </section>
        </div>

        <div class="space-y-6">
            <section class="panel p-6">
                <h2 class="panel-title mb-4">قنوات التنبيه</h2>
                @forelse ($availableChannels as $channel)
                    <label class="mb-2 flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 transition has-checked:border-emerald-500 has-checked:bg-emerald-500/[0.05] dark:border-white/10">
                        <input type="checkbox" value="{{ $channel->id }}" wire:model="channels" class="size-4 accent-emerald-500">
                        <span class="inline-flex size-8 items-center justify-center rounded-lg {{ $channel->type->tileClass() }}"><i class="bi {{ $channel->type->icon() }}"></i></span>
                        <span class="min-w-0 flex-1 truncate text-sm font-medium">{{ $channel->name }}</span>
                        @if ($channel->is_default)
                            <span class="chip chip-muted">افتراضية</span>
                        @endif
                    </label>
                @empty
                    <p class="mb-3 text-sm text-slate-500">مفيش قنوات تنبيه لسه.</p>
                    <a href="{{ route('channels.create') }}" class="btn btn-ghost btn-sm"><i class="bi bi-plus-lg"></i> إضافة قناة</a>
                @endforelse
                @if ($availableChannels->isNotEmpty())
                    <p class="hint">لو مختارتش أي قناة، التنبيهات هتروح للقنوات الافتراضية.</p>
                @endif
            </section>

            <section class="panel space-y-5 p-6 lg:sticky lg:top-6">
                <x-toggle wire:model="is_active" label="المراقبة مفعّلة" />
                <button type="submit" class="btn btn-primary w-full py-3" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save"><i class="bi bi-check2-circle"></i> حفظ</span>
                    <i wire:loading wire:target="save" class="bi bi-arrow-repeat animate-spin"></i>
                </button>
                <a href="{{ $monitor ? route('monitors.show', $monitor) : route('dashboard') }}" class="btn w-full text-slate-500 hover:text-slate-800 dark:hover:text-white">إلغاء</a>
            </section>
        </div>
    </form>
</div>
