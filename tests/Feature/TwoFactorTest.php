<?php

namespace Tests\Feature;

use App\Auth\Totp;
use App\Auth\TwoFactor;
use App\Livewire\Account\Security;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\TwoFactorChallenge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function userWithTwoFactor(): array
    {
        $user = User::factory()->create(['email' => 'me@example.com', 'password' => 'secret-pass']);
        $secret = Totp::newSecret();
        $codes = app(TwoFactor::class)->enable($user, $secret);
        $user->forceFill(['two_factor_last_step' => null])->save(); // allow the current code in tests

        return [$user->fresh(), $secret, $codes];
    }

    public function test_turning_it_on_from_the_security_page(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Security::class)
            ->call('start')
            ->assertSet('settingUp', true)
            ->assertSee('<svg', false);

        $secret = session(Security::PENDING_KEY);
        $this->assertNotEmpty($secret);

        Livewire::actingAs($user)->test(Security::class)
            ->set('settingUp', true)
            ->set('code', '000000')
            ->call('confirm')
            ->assertHasErrors('code')
            ->set('code', Totp::code($secret, Totp::step()))
            ->call('confirm')
            ->assertHasNoErrors()
            ->assertCount('recoveryCodes', 8);

        $user->refresh();
        $this->assertTrue($user->hasTwoFactor());
        $this->assertSame($secret, $user->two_factor_secret);
        $this->assertNull(session(Security::PENDING_KEY));
    }

    public function test_the_security_page_renders(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/account/security')->assertOk()->assertSee('Two-factor sign-in');
    }

    public function test_sign_in_asks_for_a_code_when_it_is_on(): void
    {
        [$user, $secret] = $this->userWithTwoFactor();

        Livewire::test(Login::class)
            ->set('email', 'me@example.com')
            ->set('password', 'secret-pass')
            ->call('login')
            ->assertRedirect(route('two-factor'));

        $this->assertGuest();

        Livewire::test(TwoFactorChallenge::class)
            ->set('code', '123456')
            ->call('verify')
            ->assertHasErrors('code');
        $this->assertGuest();

        $code = Totp::code($secret, Totp::step());

        Livewire::test(TwoFactorChallenge::class)
            ->set('code', $code)
            ->call('verify')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        // The same code can't be used again.
        auth()->logout();
        session()->put(TwoFactorChallenge::SESSION_KEY, ['id' => $user->id, 'remember' => false, 'at' => time()]);
        Livewire::test(TwoFactorChallenge::class)->set('code', $code)->call('verify')->assertHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_recovery_code_works_once(): void
    {
        [$user, , $codes] = $this->userWithTwoFactor();

        foreach ([true, false] as $works) {
            auth()->logout();
            session()->put(TwoFactorChallenge::SESSION_KEY, ['id' => $user->id, 'remember' => false, 'at' => time()]);

            $test = Livewire::test(TwoFactorChallenge::class)->call('toggleRecovery')->set('code', strtoupper($codes[0]))->call('verify');

            $works ? $test->assertRedirect(route('dashboard')) : $test->assertHasErrors('code');
        }

        $this->assertCount(7, $user->fresh()->two_factor_recovery_codes);
    }

    public function test_the_challenge_needs_a_password_step_first(): void
    {
        $this->get('/two-factor')->assertRedirect('/login');

        [$user] = $this->userWithTwoFactor();
        session()->put(TwoFactorChallenge::SESSION_KEY, ['id' => $user->id, 'remember' => false, 'at' => time() - 3600]);
        $this->get('/two-factor')->assertRedirect('/login');
    }

    public function test_turning_it_off_needs_the_password(): void
    {
        [$user] = $this->userWithTwoFactor();

        Livewire::actingAs($user)->test(Security::class)
            ->call('ask', 'disable')
            ->set('password', 'wrong')
            ->call('confirmPassword')
            ->assertHasErrors('password')
            ->set('password', 'secret-pass')
            ->call('confirmPassword')
            ->assertHasNoErrors();

        $this->assertFalse($user->fresh()->hasTwoFactor());
    }

    public function test_the_server_owner_can_turn_it_off(): void
    {
        [$user] = $this->userWithTwoFactor();

        $this->artisan('pingfox:2fa-off', ['email' => 'me@example.com'])->assertSuccessful();
        $this->assertFalse($user->fresh()->hasTwoFactor());

        $this->artisan('pingfox:2fa-off', ['email' => 'nobody@example.com'])->assertFailed();
    }

    public function test_sign_in_without_two_factor_still_works(): void
    {
        User::factory()->create(['email' => 'plain@example.com', 'password' => 'secret-pass']);

        Livewire::test(Login::class)
            ->set('email', 'plain@example.com')
            ->set('password', 'secret-pass')
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }
}
