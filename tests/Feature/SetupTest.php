<?php

namespace Tests\Feature;

use App\Livewire\Auth\Setup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_install_sends_login_to_setup(): void
    {
        $this->get('/login')->assertRedirect('/setup');
        $this->get('/setup')->assertOk()->assertSee('Welcome to Pingfox');
    }

    public function test_setup_creates_the_first_user_and_signs_in(): void
    {
        Livewire::test(Setup::class)
            ->set('name', 'Mohamed')
            ->set('email', 'admin@example.com')
            ->set('password', 'secret-pass')
            ->set('password_confirmation', 'secret-pass')
            ->call('save')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'admin@example.com']);
    }

    public function test_setup_is_closed_once_a_user_exists(): void
    {
        User::factory()->create();

        $this->get('/setup')->assertRedirect('/login');
        $this->get('/login')->assertOk();
    }
}
