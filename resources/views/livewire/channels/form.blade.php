<div class="mx-auto max-w-2xl">
    <a href="{{ route('channels.index') }}" class="mb-5 inline-flex items-center gap-1.5 text-sm text-slate-500 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
        <i class="bi bi-arrow-left rtl:rotate-180"></i> {{ __('Alert channels') }}
    </a>

    <h1 class="mb-8 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">
        {{ $channel ? __('Edit channel') : __('New alert channel') }}
    </h1>

    <form wire:submit="save" novalidate class="space-y-6">
        <section class="panel p-6">
            <h2 class="panel-title mb-4">{{ __('Channel type') }}</h2>
            <div class="grid gap-3 sm:grid-cols-2">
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
                <label class="label" for="name">{{ __('Name') }}</label>
                <input type="text" id="name" @class(['input', 'input-invalid' => $errors->has('name')]) wire:model="name" placeholder="{{ __('e.g. Support team group') }}">
                @error('name') <p class="error">{{ $message }}</p> @enderror
            </div>

            @if ($type === 'telegram')
                <div x-data="{ show: false }">
                    <label class="label" for="bot_token">Bot Token</label>
                    <div class="relative">
                        <input :type="show ? 'text' : 'password'" id="bot_token" @class(['input ltr pe-11', 'input-invalid' => $errors->has('bot_token')])
                               wire:model="bot_token" placeholder="123456789:AA…" autocomplete="off">
                        <button type="button" class="absolute end-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 dark:hover:text-white" @click="show = !show" aria-label="{{ __('Show') }}">
                            <i class="bi" :class="show ? 'bi-eye-slash' : 'bi-eye'"></i>
                        </button>
                    </div>
                    @error('bot_token') <p class="error">{{ $message }}</p> @enderror
                    <p class="hint">{!! __('Create a bot with :botfather and paste its token.', ['botfather' => '<span class="ltr font-medium">@BotFather</span>']) !!}</p>
                </div>
                <div>
                    <label class="label" for="chat_id">Chat ID</label>
                    <div class="flex gap-2">
                        <input type="text" id="chat_id" @class(['input ltr', 'input-invalid' => $errors->has('chat_id')]) wire:model="chat_id" placeholder="-1001234567890">
                        <button type="button" class="btn btn-ghost shrink-0" wire:click="detectChatId" wire:loading.attr="disabled" wire:target="detectChatId">
                            <i class="bi bi-magic" wire:loading.remove wire:target="detectChatId"></i>
                            <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="detectChatId"></i>
                            {{ __('Detect') }}
                        </button>
                    </div>
                    @error('chat_id') <p class="error">{{ $message }}</p> @enderror
                    <p class="hint">{{ __('Send /start to your bot (or add it to a group and send a message), then press Detect.') }}</p>
                </div>
            @elseif ($type === 'email')
                <div>
                    <label class="label" for="emails">{{ __('E-mail') }}</label>
                    <input type="text" id="emails" @class(['input ltr', 'input-invalid' => $errors->has('emails')]) wire:model="emails" placeholder="ops@example.com, me@example.com">
                    @error('emails') <p class="error">{{ $message }}</p> @enderror
                    <p class="hint">{{ __('Separate several addresses with commas. Sending uses the MAIL_* settings.') }}</p>
                </div>
            @elseif ($type === 'discord')
                <div>
                    <label class="label" for="url">{{ __('Discord webhook URL') }}</label>
                    <input type="url" id="url" @class(['input ltr', 'input-invalid' => $errors->has('url')]) wire:model="url" placeholder="https://discord.com/api/webhooks/…" autocomplete="off">
                    @error('url') <p class="error">{{ $message }}</p> @enderror
                    <p class="hint">{{ __('In Discord: Server settings → Integrations → Webhooks → New webhook, pick the channel, then Copy webhook URL.') }}</p>
                </div>
            @else
                <div>
                    <label class="label" for="url">{{ __('Webhook URL') }}</label>
                    <input type="url" id="url" @class(['input ltr', 'input-invalid' => $errors->has('url')]) wire:model="url" placeholder="https://hooks.example.com/pingfox">
                    @error('url') <p class="error">{{ $message }}</p> @enderror
                    <p class="hint">{{ __('Pingfox sends a JSON POST with event, title, lines, url and text.') }}</p>
                </div>
            @endif
        </section>

        <section class="panel space-y-5 p-6">
            <x-toggle wire:model="is_default" :label="__('Default channel')" :hint="__('Used by every monitor that has no channels of its own.')" />
            <x-toggle wire:model="is_active" :label="__('Enabled')" />
        </section>

        <div class="flex gap-3">
            <button type="submit" class="btn btn-primary px-8" wire:loading.attr="disabled" wire:target="save">
                <i class="bi bi-check2-circle"></i> {{ __('Save') }}
            </button>
            <a href="{{ route('channels.index') }}" class="btn text-slate-500 hover:text-slate-800 dark:hover:text-white">{{ __('Cancel') }}</a>
        </div>
    </form>
</div>
