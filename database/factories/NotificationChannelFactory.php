<?php

namespace Database\Factories;

use App\Enums\NotificationChannelType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\NotificationChannel>
 */
class NotificationChannelFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Webhook',
            'type' => NotificationChannelType::Webhook,
            'config' => ['url' => 'https://hooks.example.test/pingfox'],
            'is_active' => true,
            'is_default' => true,
        ];
    }

    public function telegram(): static
    {
        return $this->state(fn () => [
            'name' => 'Telegram',
            'type' => NotificationChannelType::Telegram,
            'config' => ['bot_token' => '123:abc', 'chat_id' => '42'],
        ]);
    }
}
