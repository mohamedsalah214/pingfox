<?php

namespace App\Console\Commands;

use App\Auth\TwoFactor;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * For the server owner when someone lost their phone and their recovery codes.
 */
class DisableTwoFactor extends Command
{
    protected $signature = 'pingfox:2fa-off {email : The account to unlock}';

    protected $description = 'Turn off two-factor sign-in for an account';

    public function handle(TwoFactor $twoFactor): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->components->error('No account with that e-mail.');

            return self::FAILURE;
        }

        if (! $user->hasTwoFactor()) {
            $this->components->info('Two-factor sign-in is already off for this account.');

            return self::SUCCESS;
        }

        $twoFactor->disable($user);
        $this->components->info("Two-factor sign-in is now off for {$user->email}. They can sign in with their password and turn it on again.");

        return self::SUCCESS;
    }
}
