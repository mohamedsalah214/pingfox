<?php

namespace Database\Factories;

use App\Models\MaintenanceWindow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceWindow>
 */
class MaintenanceWindowFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'Server upgrade',
            'description' => null,
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->addHour(),
            'all_monitors' => false,
        ];
    }

    public function everything(): static
    {
        return $this->state(fn () => ['all_monitors' => true]);
    }

    public function upcoming(): static
    {
        return $this->state(fn () => ['starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2)]);
    }

    public function ended(): static
    {
        return $this->state(fn () => ['starts_at' => now()->subHours(3), 'ends_at' => now()->subHour()]);
    }
}
