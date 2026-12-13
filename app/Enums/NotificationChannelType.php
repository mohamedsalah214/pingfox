<?php

namespace App\Enums;

use App\Alerting\Senders\EmailSender;
use App\Alerting\Senders\TelegramSender;
use App\Alerting\Senders\WebhookSender;

enum NotificationChannelType: string
{
    case Telegram = 'telegram';
    case Email = 'email';
    case Webhook = 'webhook';

    public function label(): string
    {
        return match ($this) {
            self::Telegram => 'تيليجرام',
            self::Email => 'البريد الإلكتروني',
            self::Webhook => 'Webhook',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Telegram => 'bi-telegram',
            self::Email => 'bi-envelope',
            self::Webhook => 'bi-link-45deg',
        };
    }

    /** @return class-string<\App\Alerting\Senders\AlertSender> */
    public function senderClass(): string
    {
        return match ($this) {
            self::Telegram => TelegramSender::class,
            self::Email => EmailSender::class,
            self::Webhook => WebhookSender::class,
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type) => [$type->value => $type->label()])->all();
    }
}
