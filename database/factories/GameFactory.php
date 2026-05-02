<?php

namespace Database\Factories;

use App\Models\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Game>
 */
class GameFactory extends Factory
{
    public function definition(): array
    {
        return [
            'campaign_id' => Campaign::factory(),
            'prize_id'    => null,
            'account'     => fake()->userName(),
            'segment'     => fake()->randomElement(['low', 'med', 'high']),
            'finished_at' => null,
        ];
    }
}
