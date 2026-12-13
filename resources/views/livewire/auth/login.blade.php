<div class="card">
    <div class="card-body p-4">
        <form wire:submit="login" novalidate>
            <div class="mb-3">
                <label for="email" class="form-label">البريد الإلكتروني</label>
                <input type="email" id="email" class="form-control ltr @error('email') is-invalid @enderror"
                       wire:model="email" autocomplete="username" autofocus>
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">كلمة المرور</label>
                <input type="password" id="password" class="form-control ltr @error('password') is-invalid @enderror"
                       wire:model="password" autocomplete="current-password">
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" id="remember" wire:model="remember">
                <label class="form-check-label" for="remember">تذكرني</label>
            </div>

            <button type="submit" class="btn btn-primary w-100" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="login">دخول</span>
                <span wire:loading wire:target="login" class="spinner-border spinner-border-sm"></span>
            </button>
        </form>
    </div>
</div>
