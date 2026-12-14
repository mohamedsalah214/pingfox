<?php

namespace App\Alerting\Senders;

use App\Alerting\Alert;
use App\Alerting\AlertDeliveryException;
use App\Models\NotificationChannel;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

class EmailSender implements AlertSender
{
    public function send(NotificationChannel $channel, Alert $alert): void
    {
        $emails = self::parseEmails((string) $channel->setting('emails'));

        if ($emails === []) {
            throw new AlertDeliveryException(__('The channel has no valid e-mail address.'));
        }

        Mail::raw($alert->toText(), function (Message $message) use ($emails, $alert) {
            $message->to($emails)->subject('[Pingfox] '.$alert->title);
        });
    }

    /** @return list<string> */
    public static function parseEmails(string $value): array
    {
        return collect(preg_split('/[\s,;]+/', $value) ?: [])
            ->map(fn ($email) => trim($email))
            ->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->values()
            ->all();
    }
}
