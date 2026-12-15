<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

use function Laravel\Prompts\password;

/**
 * For the server owner who forgot the dashboard password: there is no e-mail
 * reset in a self-hosted install, so it is set again from the command line.
 */
class ResetPassword extends Command
{
    protected $signature = 'pingfox:password {email : The account to set a new password for}';

    protected $description = 'Set a new password for an account';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->components->error('No account with that e-mail.');

            return self::FAILURE;
        }

        $new = password('New password', required: true, validate: fn (string $value) => strlen($value) < 8
            ? 'The password must be at least 8 characters.'
            : null);

        if (password('Repeat the new password', required: true) !== $new) {
            $this->components->error('The two passwords are not the same. Nothing was changed.');

            return self::FAILURE;
        }

        $user->forceFill(['password' => $new, 'remember_token' => null])->save();

        // Sign out every browser that was signed in with the old password.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        $this->components->info("New password set for {$user->email}.");

        return self::SUCCESS;
    }
}
