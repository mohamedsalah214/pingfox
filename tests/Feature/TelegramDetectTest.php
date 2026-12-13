<?php

namespace Tests\Feature;

use App\Livewire\Channels\ChannelForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class TelegramDetectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_it_fills_the_chat_id_from_the_latest_message(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => [
            ['update_id' => 1, 'message' => ['chat' => ['id' => 11, 'first_name' => 'Old', 'type' => 'private']]],
            ['update_id' => 2, 'message' => ['chat' => ['id' => -100200, 'title' => 'Ops team', 'type' => 'supergroup']]],
        ]])]);

        Livewire::test(ChannelForm::class)
            ->set('type', 'telegram')
            ->set('bot_token', '123:abc')
            ->call('detectChatId')
            ->assertHasNoErrors()
            ->assertSet('chat_id', '-100200')
            ->assertSet('name', 'Telegram — Ops team');
    }

    public function test_it_explains_what_to_do_when_the_bot_has_no_messages(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);

        Livewire::test(ChannelForm::class)
            ->set('type', 'telegram')
            ->set('bot_token', '123:abc')
            ->call('detectChatId')
            ->assertHasErrors('chat_id')
            ->assertSet('chat_id', '');
    }

    public function test_a_wrong_token_is_reported_without_echoing_it(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Unauthorized'], 401)]);

        Livewire::test(ChannelForm::class)
            ->set('type', 'telegram')
            ->set('bot_token', '123:secret-token')
            ->call('detectChatId')
            ->assertHasErrors(['bot_token' => 'Telegram rejected the token. Check it and try again.']);
    }
}
