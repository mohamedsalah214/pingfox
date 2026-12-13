<?php

namespace App\Alerting\Senders;

use App\Alerting\Alert;
use App\Alerting\AlertDeliveryException;
use App\Models\NotificationChannel;
use Illuminate\Support\Facades\Http;

class TelegramSender implements AlertSender
{
    public function send(NotificationChannel $channel, Alert $alert): void
    {
        $token = $channel->setting('bot_token');
        $chatId = $channel->setting('chat_id');

        if (blank($token) || blank($chatId)) {
            throw new AlertDeliveryException(__('Telegram settings are incomplete (bot token / chat ID).'));
        }

        $response = Http::timeout(15)->post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $alert->toText(),
            'disable_web_page_preview' => true,
        ]);

        if ($response->failed()) {
            // Never include the URL in the message: it contains the bot token.
            $description = $response->json('description') ?? "HTTP {$response->status()}";

            throw new AlertDeliveryException(__('Telegram rejected the message: :reason', ['reason' => $description]));
        }
    }
}
