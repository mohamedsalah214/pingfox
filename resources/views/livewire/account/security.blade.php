<div class="mx-auto max-w-2xl">
    <h1 class="mb-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">{{ __('Security') }}</h1>
    <p class="mb-6 text-sm text-slate-500 dark:text-slate-400"><span dir="auto">{{ $user->name }}</span> · <span class="ltr">{{ $user->email }}</span></p>

    @include('livewire.account.tabs')

    {{-- Recovery codes, shown once --}}
    @if ($recoveryCodes)
        <section class="panel mb-6 border-amber-500/40 p-6" x-data="{ copied: false, codes: @js(implode("\n", $recoveryCodes)) }">
            <div class="mb-4 flex items-start gap-3">
                <i class="bi bi-key-fill mt-0.5 text-amber-500"></i>
                <div>
                    <h2 class="font-semibold text-slate-900 dark:text-white">{{ __('Save your recovery codes') }}</h2>
                    <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">{{ __('If you lose your phone, each of these codes lets you sign in once. They are shown only now: keep them somewhere safe, like a password manager.') }}</p>
                </div>
            </div>
            <div class="ltr grid grid-cols-2 gap-2 rounded-xl bg-slate-50 p-4 font-mono text-sm text-slate-800 dark:bg-black/30 dark:text-slate-200">
                @foreach ($recoveryCodes as $code)
                    <span>{{ $code }}</span>
                @endforeach
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <button type="button" class="btn btn-ghost btn-sm" @click="navigator.clipboard.writeText(codes).then(() => { copied = true; setTimeout(() => copied = false, 1500) })">
                    <i class="bi" :class="copied ? 'bi-check2 text-emerald-500' : 'bi-copy'"></i> {{ __('Copy') }}
                </button>
                <button type="button" class="btn btn-primary btn-sm" wire:click="hideCodes"><i class="bi bi-check2"></i> {{ __('I saved them') }}</button>
            </div>
        </section>
    @endif

    <section class="panel p-6">
        <div class="flex flex-wrap items-start gap-4">
            <span @class([
                'inline-flex size-11 shrink-0 items-center justify-center rounded-xl text-xl',
                'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' => $enabled,
                'bg-slate-100 text-slate-500 dark:bg-white/[0.06] dark:text-slate-400' => ! $enabled,
            ])><i class="bi {{ $enabled ? 'bi-shield-check' : 'bi-shield' }}"></i></span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-semibold text-slate-900 dark:text-white">{{ __('Two-factor sign-in') }}</h2>
                    @if ($enabled)
                        <span class="chip bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">{{ __('On') }}</span>
                    @else
                        <span class="chip bg-slate-100 text-slate-600 dark:bg-white/[0.06] dark:text-slate-300">{{ __('Off') }}</span>
                    @endif
                </div>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    @if ($enabled)
                        {{ __('On since :date. Signing in needs your password and a code from your authenticator app.', ['date' => $user->two_factor_confirmed_at->translatedFormat('j M Y')]) }}
                        <br>{{ trans_choice('{0} No recovery codes left.|{1} :count recovery code left.|[2,*] :count recovery codes left.', $codesLeft) }}
                    @else
                        {{ __('Protect the dashboard with a 6-digit code from an app like Google Authenticator, Microsoft Authenticator or 1Password, on top of your password.') }}
                    @endif
                </p>
            </div>
        </div>

        @if (! $enabled && ! $settingUp)
            <button type="button" class="btn btn-primary mt-6" wire:click="start"><i class="bi bi-shield-lock"></i> {{ __('Turn on two-factor sign-in') }}</button>
        @endif

        {{-- Set-up: scan, then confirm with a code --}}
        @if ($settingUp && $secret)
            <div class="mt-6 border-t border-slate-100 pt-6 dark:border-white/[0.06]">
                <ol class="space-y-6">
                    <li>
                        <p class="mb-3 text-sm font-medium text-slate-800 dark:text-slate-200">1. {{ __('Scan this QR code with your authenticator app') }}</p>
                        <div class="flex flex-wrap items-center gap-6">
                            <div class="rounded-xl bg-white p-3 shadow-sm ring-1 ring-slate-200 [&_svg]:block [&_svg]:size-44">{!! $qr !!}</div>
                            <div class="min-w-0 flex-1 text-sm text-slate-500 dark:text-slate-400">
                                {{ __('Can\'t scan it? Add the account by hand with this key:') }}
                                <div class="ltr mt-2 break-all rounded-lg bg-slate-50 px-3 py-2 font-mono text-sm tracking-wider text-slate-800 dark:bg-black/30 dark:text-slate-200">{{ trim(chunk_split($secret, 4, ' ')) }}</div>
                            </div>
                        </div>
                    </li>
                    <li>
                        <form wire:submit="confirm" novalidate>
                            <label class="mb-3 block text-sm font-medium text-slate-800 dark:text-slate-200" for="code">2. {{ __('Enter the 6-digit code the app shows') }}</label>
                            <div class="flex flex-wrap gap-2">
                                <input type="text" id="code" @class(['input ltr w-44 text-center font-mono text-xl tracking-[0.4em]', 'input-invalid' => $errors->has('code')])
                                       wire:model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000">
                                <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle"></i> {{ __('Confirm and turn on') }}</button>
                                <button type="button" class="btn text-slate-500 hover:text-slate-800 dark:hover:text-white" wire:click="cancel">{{ __('Cancel') }}</button>
                            </div>
                            @error('code') <p class="error">{{ $message }}</p> @enderror
                        </form>
                    </li>
                </ol>
            </div>
        @endif

        {{-- Turned on: new recovery codes, or turn off (password needed) --}}
        @if ($enabled)
            @if ($confirming)
                <form wire:submit="confirmPassword" novalidate class="mt-6 border-t border-slate-100 pt-6 dark:border-white/[0.06]">
                    <label class="label" for="password">
                        {{ $confirming === 'disable' ? __('Enter your password to turn off two-factor sign-in') : __('Enter your password to make new recovery codes') }}
                    </label>
                    <div class="flex flex-wrap gap-2">
                        <x-password-input class="min-w-0 flex-[1_1_14rem]" id="password" :invalid="$errors->has('password')" wire:model="password" autocomplete="current-password" autofocus />
                        <button type="submit" @class(['btn', 'btn-danger' => $confirming === 'disable', 'btn-primary' => $confirming !== 'disable'])>
                            {{ $confirming === 'disable' ? __('Turn off') : __('Make new codes') }}
                        </button>
                        <button type="button" class="btn text-slate-500 hover:text-slate-800 dark:hover:text-white" wire:click="cancel">{{ __('Cancel') }}</button>
                    </div>
                    @error('password') <p class="error">{{ $message }}</p> @enderror
                </form>
            @else
                <div class="mt-6 flex flex-wrap gap-2">
                    <button type="button" class="btn btn-ghost" wire:click="ask('codes')"><i class="bi bi-key"></i> {{ __('New recovery codes') }}</button>
                    <button type="button" class="btn btn-ghost text-rose-600" wire:click="ask('disable')"><i class="bi bi-shield-x"></i> {{ __('Turn off') }}</button>
                </div>
            @endif
        @endif
    </section>

    <p class="mt-6 text-xs text-slate-400">
        <i class="bi bi-info-circle"></i>
        {{ __('Locked out without your phone or recovery codes? On the server, run: php artisan pingfox:2fa-off your@email.com') }}
    </p>
</div>
