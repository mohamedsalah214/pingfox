<div class="panel p-6 shadow-xl shadow-slate-900/5 sm:p-8 dark:bg-ink-900/70 dark:backdrop-blur-xl">
    <form wire:submit="login" novalidate class="space-y-5">
        <div>
            <label for="email" class="label">{{ __('E-mail') }}</label>
            <input type="email" id="email" @class(['input ltr', 'input-invalid' => $errors->has('email')])
                   wire:model="email" autocomplete="username" autofocus placeholder="you@example.com">
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="label">{{ __('Password') }}</label>
            <input type="password" id="password" @class(['input ltr', 'input-invalid' => $errors->has('password')])
                   wire:model="password" autocomplete="current-password" placeholder="••••••••">
            @error('password') <p class="error">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400">
            <input type="checkbox" wire:model="remember" class="size-4 rounded border-slate-300 accent-emerald-500">
            {{ __('Remember me') }}
        </label>

        <button type="submit" class="btn btn-primary w-full py-3" wire:loading.attr="disabled" wire:target="login">
            <span wire:loading.remove wire:target="login">{{ __('Sign in') }}</span>
            <i wire:loading wire:target="login" class="bi bi-arrow-repeat animate-spin"></i>
        </button>
    </form>
</div>
