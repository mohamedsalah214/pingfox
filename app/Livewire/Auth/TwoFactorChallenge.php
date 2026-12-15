<?php

namespace App\Livewire\Auth;

use App\Auth\TwoFactor;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Second sign-in step: the password was right, now the 6-digit code from the
 * authenticator app (or a recovery code) is needed.
 */
#[Layout('layouts.guest')]
class TwoFactorChallenge extends Component
{
    public const SESSION_KEY = 'login.two_factor';

    /** How long after the password step the code can still be entered. */
    public const EXPIRES_SECONDS = 600;

    public string $code = '';

    public bool $recovery = false;

    public function mount()
    {
        return $this->pending() ? null : $this->redirectRoute('login');
    }

    public function toggleRecovery(): void
    {
        $this->recovery = ! $this->recovery;
        $this->code = '';
        $this->resetErrorBag();
    }

    public function verify()
    {
        $twoFactor = app(TwoFactor::class);

        $pending = $this->pending();

        if (! $pending) {
            return $this->redirectRoute('login');
        }

        $this->validate(['code' => ['required', 'string', 'max:30']], [], ['code' => __('code')]);

        $user = User::find($pending['id']);
        $key = 'two-factor:'.$pending['id'];

        if (! $user || ! $user->hasTwoFactor()) {
            session()->forget(self::SESSION_KEY);

            return $this->redirectRoute('login');
        }

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('code', __('Too many attempts. Try again in :seconds seconds.', ['seconds' => RateLimiter::availableIn($key)]));

            return null;
        }

        $ok = $this->recovery
            ? $twoFactor->useRecoveryCode($user, $this->code)
            : $twoFactor->verifyCode($user, $this->code);

        if (! $ok) {
            RateLimiter::hit($key);
            $this->addError('code', $this->recovery ? __('That recovery code is not valid.') : __('That code is not valid. Check the time on your phone and try the newest code.'));

            return null;
        }

        RateLimiter::clear($key);
        session()->forget(self::SESSION_KEY);

        Auth::login($user, (bool) $pending['remember']);
        session()->regenerate();

        if ($this->recovery) {
            session()->flash('toast', [
                'message' => trans_choice('{0} You used your last recovery code — make new ones now|{1} :count recovery code left|[2,*] :count recovery codes left', count($user->two_factor_recovery_codes ?? [])),
                'type' => 'info',
            ]);
        }

        return redirect()->intended(route('dashboard'));
    }

    /** @return array{id: int, remember: bool, at: int}|null */
    protected function pending(): ?array
    {
        $pending = session(self::SESSION_KEY);

        if (! is_array($pending) || ($pending['at'] ?? 0) < time() - self::EXPIRES_SECONDS) {
            return null;
        }

        return $pending;
    }

    public function render()
    {
        return view('livewire.auth.two-factor')->title(__('Two-factor sign-in'));
    }
}
