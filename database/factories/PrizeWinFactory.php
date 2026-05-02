<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\Prize;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PrizeWin>
 */
class PrizeWinFactory extends Factory
{
    public function definition(): array
    {
        return [
            'prize_id' => Prize::factory(),
            'game_id'  => Game::factory(),
        ];
    }
}
