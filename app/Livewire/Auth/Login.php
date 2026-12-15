<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.guest')]
class Login extends Component
{
    #[Validate('required|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    public function mount()
    {
        // Fresh install: create the first account from the browser.
        if (User::query()->doesntExist()) {
            return $this->redirectRoute('setup');
        }

        return null;
    }

    public function login()
    {
        $this->validate();

        $key = 'login:'.Str::lower($this->email).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', __('Too many attempts. Try again in :seconds seconds.', ['seconds' => RateLimiter::availableIn($key)]));

            return null;
        }

        $user = User::query()->where('email', $this->email)->first();

        if (! $user || ! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($key);
            $this->addError('email', __('These credentials do not match our records.'));

            return null;
        }

        RateLimiter::clear($key);

        // Two-factor on: the password was right, now ask for the app's code.
        if ($user->hasTwoFactor()) {
            session()->regenerate();
            session()->put(TwoFactorChallenge::SESSION_KEY, ['id' => $user->id, 'remember' => $this->remember, 'at' => time()]);

            return $this->redirectRoute('two-factor');
        }

        Auth::login($user, $this->remember);
        session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function render()
    {
        return view('livewire.auth.login')->title(__('Sign in'));
    }
}
