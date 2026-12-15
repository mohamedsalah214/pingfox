<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ResetPasswordCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sets_a_new_password(): void
    {
        $user = User::factory()->create(['email' => 'owner@pingfox.test']);

        $this->artisan('pingfox:password', ['email' => 'owner@pingfox.test'])
            ->expectsQuestion('New password', 'brand-new-pass-1')
            ->expectsQuestion('Repeat the new password', 'brand-new-pass-1')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('brand-new-pass-1', $user->fresh()->password));
    }

    public function test_it_changes_nothing_when_the_passwords_differ(): void
    {
        $user = User::factory()->create(['email' => 'owner@pingfox.test']);
        $old = $user->password;

        $this->artisan('pingfox:password', ['email' => 'owner@pingfox.test'])
            ->expectsQuestion('New password', 'brand-new-pass-1')
            ->expectsQuestion('Repeat the new password', 'something-else-2')
            ->assertFailed();

        $this->assertSame($old, $user->fresh()->password);
    }

    public function test_unknown_email(): void
    {
        $this->artisan('pingfox:password', ['email' => 'nobody@pingfox.test'])->assertFailed();
    }
}
