<?php

namespace Database\Factories;

use App\Models\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Prize>
 */
class PrizeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'campaign_id' => Campaign::factory(),
            'name'        => fake()->word(),
            'segment'     => fake()->randomElement(['low', 'med', 'high']),
            'weight'      => fake()->randomFloat(2, 1, 50),
            'daily_limit' => null,
            'image'       => '/assets/' . fake()->numberBetween(1, 7) . '.png',
            'starts_at'   => now()->subDays(10),
            'ends_at'     => now()->addDays(7),
        ];
    }
}
