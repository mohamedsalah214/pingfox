<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Server>
 */
class ServerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'web-'.fake()->unique()->numberBetween(1, 999),
            'is_active' => true,
        ];
    }
}
