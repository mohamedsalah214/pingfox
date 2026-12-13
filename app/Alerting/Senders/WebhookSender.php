<?php

namespace App\Alerting\Senders;

use App\Alerting\Alert;
use App\Alerting\AlertDeliveryException;
use App\Models\NotificationChannel;
use Illuminate\Support\Facades\Http;

/**
 * POSTs the alert as JSON. Works with n8n, Make, Zapier, Slack/Discord
 * bridges, or your own WhatsApp gateway.
 */
class WebhookSender implements AlertSender
{
    public function send(NotificationChannel $channel, Alert $alert): void
    {
        $url = $channel->setting('url');

        if (blank($url)) {
            throw new AlertDeliveryException('رابط الـ Webhook غير موجود.');
        }

        $response = Http::timeout(15)
            ->withUserAgent(config('raqib.user_agent'))
            ->asJson()
            ->post($url, $alert->toArray());

        if ($response->failed()) {
            throw new AlertDeliveryException("الـ Webhook رد بـ HTTP {$response->status()}");
        }
    }
}
