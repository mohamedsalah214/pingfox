<?php

namespace Database\Factories;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Monitor>
 */
class MonitorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->words(2, true)),
            'type' => MonitorType::Http,
            'url' => 'http://example.test',
            'method' => 'GET',
            'accepted_status_codes' => '200-399',
            'interval_seconds' => 60,
            'timeout_seconds' => 5,
            'retries' => 0,
            'is_active' => true,
        ];
    }

    public function keyword(string $keyword, bool $shouldExist = true): static
    {
        return $this->state(fn () => [
            'type' => MonitorType::Keyword,
            'keyword' => $keyword,
            'keyword_should_exist' => $shouldExist,
        ]);
    }

    public function port(string $host = '127.0.0.1', int $port = 80): static
    {
        return $this->state(fn () => ['type' => MonitorType::Port, 'url' => null, 'host' => $host, 'port' => $port]);
    }

    public function ping(string $host = '127.0.0.1'): static
    {
        return $this->state(fn () => ['type' => MonitorType::Ping, 'url' => null, 'host' => $host]);
    }

    /** A cron job monitor: the job calls its push URL every `$every` seconds. */
    public function push(int $every = 300, int $grace = 60): static
    {
        return $this->state(fn () => ['type' => MonitorType::Push, 'url' => null, 'interval_seconds' => $every, 'grace_seconds' => $grace]);
    }

    public function status(MonitorStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function paused(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
