<?php

namespace Tests\Feature;

use App\Alerting\Alert;
use App\Alerting\AlertDeliveryException;
use App\Alerting\Senders\DiscordSender;
use App\Enums\AlertEvent;
use App\Enums\NotificationChannelType;
use App\Livewire\Channels\ChannelForm;
use App\Models\NotificationChannel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class DiscordChannelTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://discord.com/api/webhooks/123456789012345678/abcDEF_ghi-123';

    public function test_alerts_are_sent_as_a_coloured_embed(): void
    {
        Http::fake(['discord.com/*' => Http::response(null, 204)]);

        $channel = NotificationChannel::factory()->create(['type' => NotificationChannelType::Discord, 'config' => ['url' => self::URL]]);

        app(DiscordSender::class)->send($channel, new Alert(AlertEvent::Down, 'Shop is down', ['Reason: timeout'], 'https://shop.example.com'));

        Http::assertSent(function (Request $request) {
            $embed = $request['embeds'][0];

            return $request->url() === self::URL
                && $embed['title'] === '🔴 Shop is down'
                && $embed['description'] === 'Reason: timeout'
                && $embed['url'] === 'https://shop.example.com'
                && $embed['color'] === 0xF43F5E
                && $request['allowed_mentions'] === ['parse' => []];
        });
    }

    public function test_a_failed_delivery_throws_so_the_queue_retries(): void
    {
        Http::fake(['discord.com/*' => Http::response(['message' => 'Unknown Webhook'], 404)]);

        $channel = NotificationChannel::factory()->create(['type' => NotificationChannelType::Discord, 'config' => ['url' => self::URL]]);

        $this->expectException(AlertDeliveryException::class);
        app(DiscordSender::class)->send($channel, new Alert(AlertEvent::Test, 'Test'));
    }

    public function test_the_form_accepts_only_discord_webhook_urls(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ChannelForm::class)
            ->set('type', 'discord')
            ->set('name', 'Ops channel')
            ->set('url', 'https://hooks.example.com/pingfox')
            ->call('save')
            ->assertHasErrors('url')
            ->set('url', self::URL)
            ->call('save')
            ->assertHasNoErrors();

        $channel = NotificationChannel::query()->where('name', 'Ops channel')->firstOrFail();
        $this->assertSame(NotificationChannelType::Discord, $channel->type);
        $this->assertSame(self::URL, $channel->setting('url'));

        $this->get('/channels')->assertOk()->assertSee('Ops channel')->assertSee('Discord');
    }
}
