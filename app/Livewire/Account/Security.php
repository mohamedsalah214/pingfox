<?php

namespace App\Livewire\Account;

use App\Auth\Totp;
use App\Auth\TwoFactor;
use App\Livewire\Concerns\Toasts;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Account → Security: turn two-factor sign-in on or off, and manage the
 * recovery codes.
 */
#[Layout('layouts.app')]
class Security extends Component
{
    use Toasts;

    public const PENDING_KEY = 'two_factor.pending';

    public bool $settingUp = false;

    public string $code = '';

    public string $password = '';

    /** Shown once, right after they are made. */
    public array $recoveryCodes = [];

    /** Which password-protected action is being confirmed: disable | codes */
    public ?string $confirming = null;

    public function start(): void
    {
        session()->put(self::PENDING_KEY, Totp::newSecret());
        $this->settingUp = true;
        $this->code = '';
        $this->resetErrorBag();
    }

    public function cancel(): void
    {
        session()->forget(self::PENDING_KEY);
        $this->reset('settingUp', 'code', 'confirming', 'password');
        $this->resetErrorBag();
    }

    public function confirm(): void
    {
        $twoFactor = app(TwoFactor::class);

        $secret = session(self::PENDING_KEY);

        if (! $secret) {
            $this->cancel();

            return;
        }

        $this->validate(['code' => ['required', 'string']], [], ['code' => __('code')]);

        if (Totp::verify($secret, $this->code) === null) {
            $this->addError('code', __('That code is not valid. Check the time on your phone and try the newest code.'));

            return;
        }

        $this->recoveryCodes = $twoFactor->enable(auth()->user(), $secret);
        session()->forget(self::PENDING_KEY);
        $this->reset('settingUp', 'code');

        $this->toast(__('Two-factor sign-in is on'));
    }

    public function ask(string $action): void
    {
        $this->confirming = in_array($action, ['disable', 'codes'], true) ? $action : null;
        $this->password = '';
        $this->resetErrorBag();
    }

    public function confirmPassword(): void
    {
        $twoFactor = app(TwoFactor::class);

        $this->validate(['password' => ['required', 'string']], [], ['password' => __('password')]);

        if (! Hash::check($this->password, auth()->user()->password)) {
            $this->addError('password', __('The password is incorrect.'));

            return;
        }

        if ($this->confirming === 'disable') {
            $twoFactor->disable(auth()->user());
            $this->recoveryCodes = [];
            $this->toast(__('Two-factor sign-in is off'), 'info');
        } elseif ($this->confirming === 'codes') {
            $this->recoveryCodes = $twoFactor->regenerateRecoveryCodes(auth()->user());
            $this->toast(__('New recovery codes made — the old ones no longer work'));
        }

        $this->reset('confirming', 'password');
    }

    public function hideCodes(): void
    {
        $this->recoveryCodes = [];
    }

    public function render()
    {
        $twoFactor = app(TwoFactor::class);

        $user = auth()->user();
        $secret = $this->settingUp ? session(self::PENDING_KEY) : null;

        return view('livewire.account.security', [
            'user' => $user,
            'enabled' => $user->hasTwoFactor(),
            'secret' => $secret,
            'qr' => $secret ? $twoFactor->qrSvg(Totp::uri($secret, $user->email, (string) config('app.name', 'Pingfox'))) : null,
            'codesLeft' => count($user->two_factor_recovery_codes ?? []),
        ])->title(__('Security'));
    }
}
