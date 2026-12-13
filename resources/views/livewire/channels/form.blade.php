<div class="mx-auto max-w-2xl">
    <a href="{{ route('channels.index') }}" class="mb-5 inline-flex items-center gap-1.5 text-sm text-slate-500 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
        <i class="bi bi-arrow-right"></i> قنوات التنبيه
    </a>

    <h1 class="mb-8 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">
        {{ $channel ? 'تعديل القناة' : 'قناة تنبيه جديدة' }}
    </h1>

    <form wire:submit="save" novalidate class="space-y-6">
        <section class="panel p-6">
            <h2 class="panel-title mb-4">نوع القناة</h2>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach (\App\Enums\NotificationChannelType::cases() as $option)
                    <label class="choice">
                        <input type="radio" class="sr-only" value="{{ $option->value }}" wire:model.live="type">
                        <span class="inline-flex size-10 items-center justify-center rounded-xl text-lg {{ $option->tileClass() }}"><i class="bi {{ $option->icon() }}"></i></span>
                        <span class="mt-2 text-sm font-semibold text-slate-900 dark:text-white">{{ $option->label() }}</span>
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ $option->description() }}</span>
                    </label>
                @endforeach
            </div>
        </section>

        <section class="panel space-y-5 p-6">
            <div>
                <label class="label" for="name">الاسم</label>
                <input type="text" id="name" @class(['input', 'input-invalid' => $errors->has('name')]) wire:model="name" placeholder="مثال: جروب الدعم الفني">
                @error('name') <p class="error">{{ $message }}</p> @enderror
            </div>

            @if ($type === 'telegram')
                <div x-data="{ show: false }">
                    <label class="label" for="bot_token">Bot Token</label>
                    <div class="relative">
                        <input :type="show ? 'text' : 'password'" id="bot_token" @class(['input ltr pe-11', 'input-invalid' => $errors->has('bot_token')])
                               wire:model="bot_token" placeholder="123456789:AA…" autocomplete="off">
                        <button type="button" class="absolute end-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 dark:hover:text-white" @click="show = !show" aria-label="إظهار">
                            <i class="bi" :class="show ? 'bi-eye-slash' : 'bi-eye'"></i>
                        </button>
                    </div>
                    @error('bot_token') <p class="error">{{ $message }}</p> @enderror
                    <p class="hint">اعمل بوت من <span class="ltr font-medium">@BotFather</span> وانسخ التوكن.</p>
                </div>
                <div>
                    <label class="label" for="chat_id">Chat ID</label>
                    <input type="text" id="chat_id" @class(['input ltr', 'input-invalid' => $errors->has('chat_id')]) wire:model="chat_id" placeholder="-1001234567890">
                    @error('chat_id') <p class="error">{{ $message }}</p> @enderror
                    <p class="hint">رقم المحادثة أو الجروب. ضيف البوت للجروب الأول وابعتله أي رسالة.</p>
                </div>
            @elseif ($type === 'email')
                <div>
                    <label class="label" for="emails">البريد الإلكتروني</label>
                    <input type="text" id="emails" @class(['input ltr', 'input-invalid' => $errors->has('emails')]) wire:model="emails" placeholder="ops@example.com, me@example.com">
                    @error('emails') <p class="error">{{ $message }}</p> @enderror
                    <p class="hint">ممكن أكتر من عنوان مفصولين بفاصلة. الإرسال بيستخدم إعدادات <span class="ltr">MAIL_*</span>.</p>
                </div>
            @else
                <div>
                    <label class="label" for="url">رابط الـ Webhook</label>
                    <input type="url" id="url" @class(['input ltr', 'input-invalid' => $errors->has('url')]) wire:model="url" placeholder="https://hooks.example.com/raqib">
                    @error('url') <p class="error">{{ $message }}</p> @enderror
                    <p class="hint">هيتبعت POST بصيغة JSON فيه <span class="ltr">event, title, lines, url, text</span>.</p>
                </div>
            @endif
        </section>

        <section class="panel space-y-5 p-6">
            <x-toggle wire:model="is_default" label="قناة افتراضية" hint="تُستخدم مع أي مراقب مش محدد له قنوات." />
            <x-toggle wire:model="is_active" label="مفعّلة" />
        </section>

        <div class="flex gap-3">
            <button type="submit" class="btn btn-primary px-8" wire:loading.attr="disabled" wire:target="save">
                <i class="bi bi-check2-circle"></i> حفظ
            </button>
            <a href="{{ route('channels.index') }}" class="btn text-slate-500 hover:text-slate-800 dark:hover:text-white">إلغاء</a>
        </div>
    </form>
</div>
