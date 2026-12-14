<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * First-run wizard: shown only while there are no users, so a fresh
 * install can be finished from the browser (no artisan command needed).
 */
#[Layout('layouts.guest')]
class Setup extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount()
    {
        if (User::query()->exists()) {
            return $this->redirectRoute('login');
        }

        return null;
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => __('name'),
            'email' => __('e-mail'),
            'password' => __('password'),
        ];
    }

    public function save()
    {
        $data = $this->validate();

        // Someone else finished the setup in the meantime.
        if (User::query()->exists()) {
            return $this->redirectRoute('login');
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        Auth::login($user, remember: true);
        session()->regenerate();
        session()->flash('toast', ['type' => 'success', 'message' => __('Welcome, :name! Add your first monitor to get started.', ['name' => $user->name])]);

        return $this->redirectRoute('dashboard');
    }

    public function render()
    {
        return view('livewire.auth.setup')->title(__('Setup'))->layoutData([
            'heading' => __('Welcome to Pingfox'),
            'subheading' => __('Create the admin account to get started — it takes one step.'),
        ]);
    }
}
