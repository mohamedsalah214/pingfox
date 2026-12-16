<?php

namespace App\Alerting\Senders;

use App\Alerting\Alert;
use App\Alerting\AlertDeliveryException;
use App\Enums\AlertEvent;
use App\Models\NotificationChannel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Posts the alert to a Discord channel through a channel webhook
 * (Server settings → Integrations → Webhooks), as a coloured embed.
 */
class DiscordSender implements AlertSender
{
    /** Discord webhook URLs, e.g. https://discord.com/api/webhooks/{id}/{token}. */
    public const URL_PATTERN = '#^https://(?:(?:ptb|canary)\.)?discord(?:app)?\.com/api/webhooks/\d+/[\w-]+/?$#';

    public function send(NotificationChannel $channel, Alert $alert): void
    {
        $url = $channel->setting('url');

        if (blank($url)) {
            throw new AlertDeliveryException(__('The Discord webhook URL is missing.'));
        }

        $response = Http::timeout(15)
            ->withUserAgent(config('pingfox.user_agent'))
            ->asJson()
            ->post($url, self::payload($alert));

        if ($response->failed()) {
            throw new AlertDeliveryException(__('Discord answered with HTTP :status.', ['status' => $response->status()]));
        }
    }

    public static function payload(Alert $alert): array
    {
        $embed = array_filter([
            'title' => Str::limit($alert->event->emoji().' '.$alert->title, 250),
            'description' => $alert->lines === [] ? null : Str::limit(implode("\n", $alert->lines), 4000),
            'url' => $alert->url,
            'color' => self::color($alert->event),
            'timestamp' => now()->toIso8601String(),
            'footer' => ['text' => (string) config('app.name', 'Pingfox')],
        ], fn ($value) => $value !== null);

        return [
            'username' => (string) config('app.name', 'Pingfox'),
            'embeds' => [$embed],
            'allowed_mentions' => ['parse' => []], // never ping @everyone from a monitor name
        ];
    }

    /** The embed's side colour, as Discord's decimal RGB. */
    public static function color(AlertEvent $event): int
    {
        return match ($event) {
            AlertEvent::Down => 0xF43F5E,
            AlertEvent::Recovered => 0x10B981,
            AlertEvent::SslExpiring, AlertEvent::DomainExpiring, AlertEvent::Warning => 0xF59E0B,
            AlertEvent::Test => 0x0EA5E9,
        };
    }
}
