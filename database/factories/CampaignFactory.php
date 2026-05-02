<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Campaign>
 */
class CampaignFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'       => fake()->company(),
            'timezone'   => 'Europe/London',
            'starts_at'  => now()->subDays(7),
            'ends_at'    => now()->addDays(7),
        ];
    }
}
