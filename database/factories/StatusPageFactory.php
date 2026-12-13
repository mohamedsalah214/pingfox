<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\StatusPage>
 */
class StatusPageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'Service status',
            'slug' => fake()->unique()->slug(2),
            'description' => null,
            'is_published' => true,
        ];
    }
}
