<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateUser extends Command
{
    protected $signature = 'pingfox:user';

    protected $description = 'Create a user who can sign in to the dashboard';

    public function handle(): int
    {
        $name = text('Name', required: true);
        $email = text('E-mail', required: true, validate: fn (string $value) => Validator::make(
            ['email' => $value],
            ['email' => ['email', 'unique:users,email']],
        )->errors()->first('email') ?: null);
        $password = password('Password', required: true, validate: fn (string $value) => strlen($value) < 8
            ? 'The password must be at least 8 characters.'
            : null);

        User::create(compact('name', 'email', 'password'));

        $this->components->info("User {$email} created.");

        return self::SUCCESS;
    }
}
