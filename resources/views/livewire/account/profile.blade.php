<div class="mx-auto max-w-2xl">
    <div class="mb-6 flex items-center gap-4">
        <span class="inline-flex size-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-600 text-2xl font-bold text-white shadow-lg shadow-emerald-500/25">
            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
        </span>
        <div class="min-w-0">
            <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white" dir="auto">{{ $user->name }}</h1>
            <p class="truncate text-sm text-slate-500 dark:text-slate-400"><span class="ltr">{{ $user->email }}</span> · {{ __('Member since :date', ['date' => $user->created_at->translatedFormat('j M Y')]) }}</p>
        </div>
    </div>

    @include('livewire.account.tabs')

    {{-- Name and e-mail --}}
    <form wire:submit="saveProfile" class="panel mb-6">
        <div class="panel-header">
            <i class="bi bi-person-vcard text-slate-400"></i>
            <h2 class="panel-title">{{ __('Profile') }}</h2>
        </div>
        <div class="space-y-5 p-6">
            <div>
                <label class="label" for="name">{{ __('Name') }}</label>
                <input type="text" id="name" @class(['input', 'input-invalid' => $errors->has('name')]) wire:model="name" autocomplete="name" dir="auto">
                @error('name') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="email">{{ __('E-mail') }}</label>
                <input type="email" id="email" @class(['input ltr', 'input-invalid' => $errors->has('email')]) wire:model.live.debounce.400ms="email" autocomplete="email">
                @error('email') <p class="error">{{ $message }}</p> @enderror
            </div>
            @if ($emailChanged)
                <div>
                    <label class="label" for="email_password">{{ __('Your password, to confirm the new e-mail') }}</label>
                    <x-password-input id="email_password" :invalid="$errors->has('email_password')" wire:model="email_password" autocomplete="current-password" />
                    @error('email_password') <p class="error">{{ $message }}</p> @enderror
                </div>
            @endif
        </div>
        <div class="flex justify-end border-t border-slate-100 px-6 py-4 dark:border-white/[0.06]">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> {{ __('Save') }}</button>
        </div>
    </form>

    {{-- Password --}}
    <form wire:submit="savePassword" class="panel mb-6">
        <div class="panel-header">
            <i class="bi bi-key text-slate-400"></i>
            <h2 class="panel-title">{{ __('Change password') }}</h2>
        </div>
        <div class="space-y-5 p-6">
            <div>
                <label class="label" for="current_password">{{ __('Current password') }}</label>
                <x-password-input id="current_password" :invalid="$errors->has('current_password')" wire:model="current_password" autocomplete="current-password" />
                @error('current_password') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="new_password">{{ __('New password') }}</label>
                    <x-password-input id="new_password" :invalid="$errors->has('new_password')" wire:model="new_password" autocomplete="new-password" />
                    @error('new_password') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="new_password_confirmation">{{ __('Repeat the new password') }}</label>
                    <x-password-input id="new_password_confirmation" wire:model="new_password_confirmation" autocomplete="new-password" />
                </div>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('At least 8 characters. Other browsers will be signed out.') }}</p>
        </div>
        <div class="flex justify-end border-t border-slate-100 px-6 py-4 dark:border-white/[0.06]">
            <button type="submit" class="btn btn-primary"><i class="bi bi-key"></i> {{ __('Change password') }}</button>
        </div>
    </form>

    {{-- Signed-in browsers --}}
    @if ($sessions)
        <section class="panel">
            <div class="panel-header">
                <i class="bi bi-laptop text-slate-400"></i>
                <h2 class="panel-title">{{ __('Signed-in browsers') }}</h2>
                @if (count($sessions) > 1)
                    <button type="button" class="btn btn-ghost btn-sm ms-auto text-rose-600" wire:click="signOutOtherBrowsers" wire:confirm="{{ __('Sign out every other browser?') }}">
                        <i class="bi bi-box-arrow-right rtl:rotate-180"></i> {{ __('Sign out the others') }}
                    </button>
                @endif
            </div>
            <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                @foreach ($sessions as $session)
                    <li class="flex items-center gap-3 px-6 py-3.5">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 dark:bg-white/[0.06] dark:text-slate-300"><i class="bi {{ $session['icon'] }}"></i></span>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-semibold text-slate-900 dark:text-white">
                                {{ __(':browser on :os', ['browser' => $session['browser'], 'os' => $session['os']]) }}
                                @if ($session['current'])
                                    <span class="chip ms-1 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">{{ __('This browser') }}</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">
                                <span class="ltr">{{ $session['ip'] ?? '—' }}</span> · {{ $session['current'] ? __('Active now') : $session['last_active']->diffForHumans() }}
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
