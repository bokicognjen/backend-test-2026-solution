<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Services\TileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameControllerFlipTest extends TestCase
{
    use RefreshDatabase;

    public function test_flip_fails_validation_when_game_id_is_missing(): void
    {
        $response = $this->postJson(route('api.flip'), [
            'tileIndex' => 0,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['gameId']);
    }

    public function test_flip_fails_validation_when_tile_index_is_missing(): void
    {
        $game = Game::factory()->create();

        $response = $this->postJson(route('api.flip'), [
            'gameId' => $game->id,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['tileIndex']);
    }

    public function test_flip_fails_validation_when_tile_index_is_out_of_range(): void
    {
        $game = Game::factory()->create();

        foreach ([25, -1] as $outOfRange) {
            $response = $this->postJson(route('api.flip'), [
                'gameId'    => $game->id,
                'tileIndex' => $outOfRange,
            ]);

            $response->assertStatus(422);
            $response->assertJsonValidationErrors(['tileIndex']);
        }
    }

    public function test_flip_returns_422_for_finished_game(): void
    {
        $game = Game::factory()->create(['finished_at' => now()]);

        $this->mock(TileService::class)->shouldNotReceive('flip');

        $response = $this->postJson(route('api.flip'), [
            'gameId'    => $game->id,
            'tileIndex' => 0,
        ]);

        $response->assertStatus(422);
        $response->assertJson(['error' => 'This game has already ended.']);
    }

    public function test_flip_returns_422_when_tile_service_returns_error(): void
    {
        $game = Game::factory()->create(['finished_at' => null]);

        $this->mock(TileService::class)
            ->shouldReceive('flip')
            ->andReturn(['error' => 'This tile has already been revealed.']);

        $response = $this->postJson(route('api.flip'), [
            'gameId'    => $game->id,
            'tileIndex' => 0,
        ]);

        $response->assertStatus(422);
        $response->assertJson(['error' => 'This tile has already been revealed.']);
    }

    public function test_flip_returns_200_with_tile_image_on_success(): void
    {
        $game = Game::factory()->create(['finished_at' => null]);

        $this->mock(TileService::class)
            ->shouldReceive('flip')
            ->andReturn(['tileImage' => '/assets/tile.jpg']);

        $response = $this->postJson(route('api.flip'), [
            'gameId'    => $game->id,
            'tileIndex' => 0,
        ]);

        $response->assertStatus(200);
        $response->assertExactJson(['tileImage' => '/assets/tile.jpg']);
    }

    public function test_flip_returns_200_with_message_on_winning_flip(): void
    {
        $game = Game::factory()->create(['finished_at' => null]);

        $this->mock(TileService::class)
            ->shouldReceive('flip')
            ->andReturn([
                'tileImage' => '/assets/tile.jpg',
                'message'   => 'You won Gold Coin!',
            ]);

        $response = $this->postJson(route('api.flip'), [
            'gameId'    => $game->id,
            'tileIndex' => 0,
        ]);

        $response->assertStatus(200);
        $response->assertExactJson([
            'tileImage' => '/assets/tile.jpg',
            'message'   => 'You won Gold Coin!',
        ]);
    }
}
