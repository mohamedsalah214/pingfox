<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Livewire\Account\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'name' => 'Mohamed',
            'email' => 'owner@pingfox.test',
            'password' => 'old-password-1',
        ]);
    }

    public function test_the_page_renders_in_both_languages(): void
    {
        $this->actingAs($this->user)->get('/account/profile')
            ->assertOk()
            ->assertSee('Change password')
            ->assertSee(route('account.security'));

        $this->withCookie(SetLocale::COOKIE, 'ar')->actingAs($this->user)->get('/account/profile')
            ->assertOk()
            ->assertSee(__('Change password', [], 'ar'));
    }

    public function test_the_sidebar_links_to_profile_and_security_separately(): void
    {
        $this->actingAs($this->user)->get('/')
            ->assertSee('href="'.route('account.profile').'"', false)
            ->assertSee('href="'.route('account.security').'"', false)
            ->assertSee('2FA off');
    }

    public function test_changing_the_name(): void
    {
        Livewire::actingAs($this->user)->test(Profile::class)
            ->set('name', 'Mohamed Mahmoud')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $this->assertSame('Mohamed Mahmoud', $this->user->fresh()->name);
    }

    public function test_a_new_email_needs_the_password(): void
    {
        $component = Livewire::actingAs($this->user)->test(Profile::class)
            ->set('email', 'new@pingfox.test')
            ->call('saveProfile')
            ->assertHasErrors('email_password');

        $component->set('email_password', 'wrong-password')->call('saveProfile')->assertHasErrors('email_password');
        $this->assertSame('owner@pingfox.test', $this->user->fresh()->email);

        $component->set('email_password', 'old-password-1')->call('saveProfile')->assertHasNoErrors();
        $this->assertSame('new@pingfox.test', $this->user->fresh()->email);
    }

    public function test_the_email_must_be_free(): void
    {
        User::factory()->create(['email' => 'taken@pingfox.test']);

        Livewire::actingAs($this->user)->test(Profile::class)
            ->set('email', 'taken@pingfox.test')
            ->set('email_password', 'old-password-1')
            ->call('saveProfile')
            ->assertHasErrors('email');
    }

    public function test_changing_the_password(): void
    {
        Livewire::actingAs($this->user)->test(Profile::class)
            ->set('current_password', 'wrong-password')
            ->set('new_password', 'new-password-2')
            ->set('new_password_confirmation', 'new-password-2')
            ->call('savePassword')
            ->assertHasErrors('current_password')
            ->set('current_password', 'old-password-1')
            ->set('new_password_confirmation', 'something-else')
            ->call('savePassword')
            ->assertHasErrors('new_password')
            ->set('new_password_confirmation', 'new-password-2')
            ->call('savePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('new-password-2', $this->user->fresh()->password));
    }

    public function test_signing_out_other_browsers(): void
    {
        config(['session.driver' => 'database']);

        DB::table('sessions')->insert([
            ['id' => 'other-browser', 'user_id' => $this->user->id, 'ip_address' => '10.0.0.2', 'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/130.0 Safari/537.36', 'payload' => '', 'last_activity' => now()->subHour()->timestamp],
            ['id' => 'someone-else', 'user_id' => User::factory()->create()->id, 'ip_address' => '10.0.0.3', 'user_agent' => '', 'payload' => '', 'last_activity' => now()->timestamp],
        ]);

        Livewire::actingAs($this->user)->test(Profile::class)
            ->assertSee('Chrome on Windows')
            ->call('signOutOtherBrowsers');

        $this->assertDatabaseMissing('sessions', ['id' => 'other-browser']);
        $this->assertDatabaseHas('sessions', ['id' => 'someone-else']);
    }

    public function test_user_agents_are_named(): void
    {
        $this->assertSame(['browser' => 'Edge', 'os' => 'Windows', 'icon' => 'bi-laptop'], Profile::describeAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131.0 Safari/537.36 Edg/131.0'));
        $this->assertSame('Android', Profile::describeAgent('Mozilla/5.0 (Linux; Android 14) Chrome/131.0 Mobile Safari/537.36')['os']);
        $this->assertSame('Safari', Profile::describeAgent('Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Version/18.0 Mobile/15E148 Safari/604.1')['browser']);
    }
}
