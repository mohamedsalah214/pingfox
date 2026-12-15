<?php

namespace App\Livewire\Account;

use App\Livewire\Concerns\Toasts;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Account → Profile: name and e-mail, password, and the browsers that are
 * signed in.
 */
#[Layout('layouts.app')]
class Profile extends Component
{
    use Toasts;

    public string $name = '';

    public string $email = '';

    /** Needed only when the e-mail changes. */
    public string $email_password = '';

    public string $current_password = '';

    public string $new_password = '';

    public string $new_password_confirmation = '';

    public function mount(): void
    {
        $this->name = auth()->user()->name;
        $this->email = auth()->user()->email;
    }

    public function saveProfile(): void
    {
        $user = auth()->user();
        $emailChanged = Str::lower(trim($this->email)) !== Str::lower($user->email);

        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'email_password' => $emailChanged ? ['required', 'string'] : ['nullable'],
        ], [], [
            'name' => __('name'),
            'email' => __('e-mail'),
            'email_password' => __('password'),
        ]);

        if ($emailChanged && ! Hash::check($this->email_password, $user->password)) {
            $this->addError('email_password', __('The password is incorrect.'));

            return;
        }

        $user->forceFill(['name' => trim($this->name), 'email' => Str::lower(trim($this->email))])->save();

        $this->email = $user->email;
        $this->reset('email_password');
        $this->toast(__('Profile saved'));
    }

    public function savePassword(): void
    {
        $user = auth()->user();

        $this->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [], [
            'current_password' => __('current password'),
            'new_password' => __('new password'),
        ]);

        if (! Hash::check($this->current_password, $user->password)) {
            $this->addError('current_password', __('The password is incorrect.'));

            return;
        }

        $user->forceFill(['password' => $this->new_password, 'remember_token' => Str::random(60)])->save();

        // Keep this browser signed in (with the new "remember me" token), sign out the rest.
        Auth::login($user, (bool) request()->cookie(Auth::getRecallerName()));
        $this->deleteOtherSessions();

        $this->reset('current_password', 'new_password', 'new_password_confirmation');
        $this->toast(__('Password changed. Other browsers were signed out.'));
    }

    public function signOutOtherBrowsers(): void
    {
        $count = $this->deleteOtherSessions();

        $this->toast(trans_choice('{0} No other browsers were signed in.|{1} :count other browser was signed out.|[2,*] :count other browsers were signed out.', $count), 'info');
    }

    protected function deleteOtherSessions(): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        return DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', auth()->id())
            ->where('id', '!=', session()->getId())
            ->delete();
    }

    /** @return list<array{browser: string, os: string, icon: string, ip: ?string, last_active: \Carbon\CarbonInterface, current: bool}> */
    protected function sessions(): array
    {
        if (config('session.driver') !== 'database') {
            return [];
        }

        return DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', auth()->id())
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn ($row) => [
                ...self::describeAgent((string) $row->user_agent),
                'ip' => $row->ip_address,
                'last_active' => now()->setTimestamp((int) $row->last_activity),
                'current' => $row->id === session()->getId(),
            ])
            ->all();
    }

    /** @return array{browser: string, os: string, icon: string} */
    public static function describeAgent(string $agent): array
    {
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') => 'Opera',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => __('Unknown browser'),
        };

        [$os, $icon] = match (true) {
            str_contains($agent, 'Android') => ['Android', 'bi-phone'],
            str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => ['iOS', 'bi-phone'],
            str_contains($agent, 'Windows') => ['Windows', 'bi-laptop'],
            str_contains($agent, 'Mac OS') => ['macOS', 'bi-laptop'],
            str_contains($agent, 'Linux') => ['Linux', 'bi-laptop'],
            default => [__('Unknown system'), 'bi-display'],
        };

        return ['browser' => $browser, 'os' => $os, 'icon' => $icon];
    }

    public function render()
    {
        return view('livewire.account.profile', [
            'user' => auth()->user(),
            'emailChanged' => Str::lower(trim($this->email)) !== Str::lower(auth()->user()->email),
            'sessions' => $this->sessions(),
        ])->title(__('Profile'));
    }
}
