<div class="panel p-6 shadow-xl shadow-slate-900/5 sm:p-8 dark:bg-ink-900/70 dark:backdrop-blur-xl">
    <form wire:submit="save" novalidate class="space-y-5">
        <div>
            <label for="name" class="label">{{ __('Name') }}</label>
            <input type="text" id="name" @class(['input', 'input-invalid' => $errors->has('name')]) wire:model="name" autofocus autocomplete="name">
            @error('name') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="label">{{ __('E-mail') }}</label>
            <input type="email" id="email" @class(['input ltr', 'input-invalid' => $errors->has('email')]) wire:model="email" autocomplete="username" placeholder="you@example.com">
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="label">{{ __('Password') }}</label>
                <input type="password" id="password" @class(['input ltr', 'input-invalid' => $errors->has('password')]) wire:model="password" autocomplete="new-password">
            </div>
            <div>
                <label for="password_confirmation" class="label">{{ __('Confirm password') }}</label>
                <input type="password" id="password_confirmation" class="input ltr" wire:model="password_confirmation" autocomplete="new-password">
            </div>
        </div>
        @error('password') <p class="error -mt-2">{{ $message }}</p> @enderror

        <button type="submit" class="btn btn-primary w-full py-3" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">{{ __('Get started') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></span>
            <i wire:loading wire:target="save" class="bi bi-arrow-repeat animate-spin"></i>
        </button>
    </form>
</div>
