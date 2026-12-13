<div class="mx-auto" style="max-width: 640px;">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="{{ route('channels.index') }}">قنوات التنبيه</a></li>
            <li class="breadcrumb-item active">{{ $channel ? $channel->name : 'قناة جديدة' }}</li>
        </ol>
    </nav>

    <form wire:submit="save" novalidate class="card">
        <div class="card-body">
            <div class="row g-2 mb-3">
                @foreach ($typeOptions as $value => $label)
                    <div class="col-4">
                        <input type="radio" class="btn-check" id="type-{{ $value }}" value="{{ $value }}" wire:model.live="type">
                        <label class="btn btn-outline-secondary w-100 py-2" for="type-{{ $value }}">
                            <i class="bi {{ \App\Enums\NotificationChannelType::from($value)->icon() }} d-block fs-5 mb-1"></i>
                            <span class="small">{{ $label }}</span>
                        </label>
                    </div>
                @endforeach
            </div>

            <div class="mb-3">
                <label class="form-label" for="name">الاسم</label>
                <input type="text" id="name" class="form-control @error('name') is-invalid @enderror" wire:model="name" placeholder="مثال: جروب الدعم الفني">
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            @if ($type === 'telegram')
                <div class="mb-3" x-data="{ show: false }">
                    <label class="form-label" for="bot_token">Bot Token</label>
                    <div class="input-group">
                        <input :type="show ? 'text' : 'password'" id="bot_token" class="form-control ltr @error('bot_token') is-invalid @enderror"
                               wire:model="bot_token" placeholder="123456789:AA..." autocomplete="off">
                        <button type="button" class="btn btn-light border" @click="show = !show" aria-label="إظهار">
                            <i class="bi" :class="show ? 'bi-eye-slash' : 'bi-eye'"></i>
                        </button>
                        @error('bot_token') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="form-text">اعمل بوت من <span class="ltr">@BotFather</span> وانسخ التوكن.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="chat_id">Chat ID</label>
                    <input type="text" id="chat_id" class="form-control ltr @error('chat_id') is-invalid @enderror" wire:model="chat_id" placeholder="-1001234567890">
                    @error('chat_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">رقم المحادثة أو الجروب. ضيف البوت للجروب الأول وابعتله رسالة.</div>
                </div>
            @elseif ($type === 'email')
                <div class="mb-3">
                    <label class="form-label" for="emails">البريد الإلكتروني</label>
                    <input type="text" id="emails" class="form-control ltr @error('emails') is-invalid @enderror" wire:model="emails" placeholder="ops@example.com, me@example.com">
                    @error('emails') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">ممكن أكتر من بريد مفصولين بفاصلة. الإرسال بيستخدم إعدادات <span class="ltr">MAIL_*</span> في ملف <span class="ltr">.env</span>.</div>
                </div>
            @else
                <div class="mb-3">
                    <label class="form-label" for="url">رابط الـ Webhook</label>
                    <input type="url" id="url" class="form-control ltr @error('url') is-invalid @enderror" wire:model="url" placeholder="https://hooks.example.com/raqib">
                    @error('url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">هيتبعت POST بصيغة JSON فيه <span class="ltr">event, title, lines, url, text</span> — ينفع مع n8n أو بوابة واتساب.</div>
                </div>
            @endif

            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="is_default" wire:model="is_default">
                <label class="form-check-label" for="is_default">قناة افتراضية</label>
                <div class="form-text">تُستخدم مع أي مراقب مش محدد له قنوات.</div>
            </div>
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active" wire:model="is_active">
                <label class="form-check-label" for="is_active">مفعّلة</label>
            </div>
        </div>
        <div class="card-footer bg-transparent d-flex gap-2">
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                <i class="bi bi-check-lg"></i> حفظ
            </button>
            <a href="{{ route('channels.index') }}" class="btn btn-link text-secondary">إلغاء</a>
        </div>
    </form>
</div>
