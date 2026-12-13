<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateUser extends Command
{
    protected $signature = 'raqib:user';

    protected $description = 'Create a user who can sign in to the dashboard';

    public function handle(): int
    {
        $name = text('الاسم', required: true);
        $email = text('البريد الإلكتروني', required: true, validate: fn (string $value) => Validator::make(
            ['email' => $value],
            ['email' => ['email', 'unique:users,email']],
        )->errors()->first('email') ?: null);
        $password = password('كلمة المرور', required: true, validate: fn (string $value) => strlen($value) < 8
            ? 'كلمة المرور لازم تكون 8 حروف على الأقل'
            : null);

        User::create(compact('name', 'email', 'password'));

        $this->components->info("تم إنشاء المستخدم {$email}");

        return self::SUCCESS;
    }
}
