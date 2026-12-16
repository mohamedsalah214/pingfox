<?php

namespace App\Enums;

use App\Alerting\Senders\DiscordSender;
use App\Alerting\Senders\EmailSender;
use App\Alerting\Senders\TelegramSender;
use App\Alerting\Senders\WebhookSender;

enum NotificationChannelType: string
{
    case Telegram = 'telegram';
    case Discord = 'discord';
    case Email = 'email';
    case Webhook = 'webhook';

    public function label(): string
    {
        return match ($this) {
            self::Telegram => __('Telegram'),
            self::Discord => __('Discord'),
            self::Email => __('E-mail'),
            self::Webhook => __('Webhook'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Telegram => 'bi-telegram',
            self::Discord => 'bi-discord',
            self::Email => 'bi-envelope',
            self::Webhook => 'bi-link-45deg',
        };
    }

    /** Tailwind classes for the channel's icon tile. */
    public function tileClass(): string
    {
        return match ($this) {
            self::Telegram => 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
            self::Discord => 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400',
            self::Email => 'bg-violet-500/10 text-violet-600 dark:text-violet-400',
            self::Webhook => 'bg-orange-500/10 text-orange-600 dark:text-orange-400',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Telegram => __('A bot message to a person or group'),
            self::Discord => __('A message in a Discord channel'),
            self::Email => __('An e-mail to one or more addresses'),
            self::Webhook => __('A JSON POST to any system (n8n, WhatsApp…)'),
        };
    }

    /** @return class-string<\App\Alerting\Senders\AlertSender> */
    public function senderClass(): string
    {
        return match ($this) {
            self::Telegram => TelegramSender::class,
            self::Discord => DiscordSender::class,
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
