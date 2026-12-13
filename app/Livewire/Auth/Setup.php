<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * First-run wizard: shown only while there are no users, so a fresh
 * install can be finished from the browser (no artisan command needed).
 */
#[Layout('layouts.guest')]
#[Title('الإعداد الأول')]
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
            'name' => 'الاسم',
            'email' => 'البريد الإلكتروني',
            'password' => 'كلمة المرور',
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
        session()->flash('toast', ['type' => 'success', 'message' => "أهلًا {$user->name}! ضيف أول مراقب عشان تبدأ."]);

        return $this->redirectRoute('dashboard');
    }

    public function render()
    {
        return view('livewire.auth.setup')->layoutData([
            'heading' => 'أهلًا بيك في رقيب',
            'subheading' => 'اعمل حساب المدير عشان تبدأ — خطوة واحدة بس.',
        ]);
    }
}
