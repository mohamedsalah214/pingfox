<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordFieldTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_fields_have_a_show_button(): void
    {
        $this->get('/setup')->assertOk()->assertSee('Show password')->assertSee('id="password_confirmation"', false);

        User::factory()->create();

        $this->get('/login')->assertOk()
            ->assertSee('Show password')
            ->assertSee('wire:model="password"', false)
            ->assertSee('autocomplete="current-password"', false);
    }
}
