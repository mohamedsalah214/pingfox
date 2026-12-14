<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Site>
 */
class SiteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Shop '.fake()->unique()->numberBetween(1, 999),
            'url' => 'https://shop.example.com',
            'is_active' => true,
        ];
    }

    public function pulling(string $url = 'https://shop.example.com/pingfox/metrics'): static
    {
        return $this->state(['pull_url' => $url]);
    }
}
