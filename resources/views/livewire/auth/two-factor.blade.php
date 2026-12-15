<div class="panel p-6 shadow-xl shadow-slate-900/5 sm:p-8 dark:bg-ink-900/70 dark:backdrop-blur-xl">
    <div class="mb-6 flex items-start gap-3">
        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500/10 text-lg text-emerald-600 dark:text-emerald-400">
            <i class="bi {{ $recovery ? 'bi-key' : 'bi-shield-lock' }}"></i>
        </span>
        <div>
            <h1 class="font-semibold text-slate-900 dark:text-white">{{ __('Two-factor sign-in') }}</h1>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                {{ $recovery ? __('Enter one of the recovery codes you saved when you turned on two-factor sign-in.') : __('Open your authenticator app and enter the 6-digit code for Pingfox.') }}
            </p>
        </div>
    </div>

    <form wire:submit="verify" novalidate class="space-y-5">
        <div>
            <label for="code" class="label">{{ $recovery ? __('Recovery code') : __('Code') }}</label>
            @if ($recovery)
                <input type="text" id="code" @class(['input ltr font-mono tracking-wider', 'input-invalid' => $errors->has('code')])
                       wire:model="code" autocomplete="off" autocapitalize="off" spellcheck="false" autofocus placeholder="xxxxx-xxxxx" wire:key="recovery-input">
            @else
                <input type="text" id="code" @class(['input ltr text-center font-mono text-2xl tracking-[0.5em]', 'input-invalid' => $errors->has('code')])
                       wire:model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus placeholder="000000" wire:key="otp-input">
            @endif
            @error('code') <p class="error">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="btn btn-primary w-full py-3" wire:loading.attr="disabled" wire:target="verify">
            <span wire:loading.remove wire:target="verify">{{ __('Verify') }}</span>
            <i wire:loading wire:target="verify" class="bi bi-arrow-repeat animate-spin"></i>
        </button>
    </form>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 text-sm">
        <button type="button" wire:click="toggleRecovery" class="font-medium text-emerald-600 hover:underline dark:text-emerald-400">
            {{ $recovery ? __('Use the code from my app') : __('Lost your phone? Use a recovery code') }}
        </button>
        <a href="{{ route('login') }}" class="text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white">{{ __('Back') }}</a>
    </div>
</div>
