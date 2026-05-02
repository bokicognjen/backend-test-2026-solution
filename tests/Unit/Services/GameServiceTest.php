<?php

namespace Tests\Unit\Services;

use App\Models\Campaign;
use App\Models\Game;
use App\Models\Prize;
use App\Models\Tile;
use App\Services\GameService;
use App\Services\TileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameServiceTest extends TestCase
{
    use RefreshDatabase;

    private Campaign $campaign;

    protected function setUp(): void
    {
        parent::setUp();
        $this->campaign = Campaign::factory()->create();
    }

    private function fakeTiles(Game $game): array
    {
        $now = now();
        return collect(range(0, 24))->map(fn ($i) => [
            'game_id'     => $game->id,
            'prize_id'    => null,
            'tile_index'  => $i,
            'is_revealed' => false,
            'created_at'  => $now,
            'updated_at'  => $now,
        ])->all();
    }

    public function test_get_or_create_returns_existing_unfinished_game(): void
    {
        $existing = Game::factory()->create([
            'campaign_id' => $this->campaign->id,
            'account'     => 'player-1',
            'segment'     => 'low',
            'finished_at' => null,
        ]);

        $this->mock(TileService::class)->shouldNotReceive('generateTiles');

        $game = app(GameService::class)->getOrCreate('player-1', 'low', $this->campaign);

        $this->assertSame($existing->id, $game->id);
        $this->assertDatabaseCount('games', 1);
    }

    public function test_get_or_create_does_not_reuse_game_from_different_segment(): void
    {
        Game::factory()->create([
            'campaign_id' => $this->campaign->id,
            'account'     => 'player-1',
            'segment'     => 'low',
            'finished_at' => null,
        ]);

        $this->mock(TileService::class)
            ->shouldReceive('generateTiles')
            ->once()
            ->andReturnUsing(fn (Game $g) => $this->fakeTiles($g));

        $game = app(GameService::class)->getOrCreate('player-1', 'high', $this->campaign);

        $this->assertSame('high', $game->segment);
        $this->assertDatabaseCount('games', 2);
    }

    public function test_get_or_create_creates_new_game_when_none_exists(): void
    {
        $this->mock(TileService::class)
            ->shouldReceive('generateTiles')
            ->once()
            ->andReturnUsing(fn (Game $g) => $this->fakeTiles($g));

        $game = app(GameService::class)->getOrCreate('player-1', 'low', $this->campaign);

        $this->assertDatabaseHas('games', [
            'campaign_id' => $this->campaign->id,
            'account'     => 'player-1',
            'segment'     => 'low',
            'finished_at' => null,
        ]);
        $this->assertSame('player-1', $game->account);
        $this->assertSame('low', $game->segment);
    }

    public function test_get_or_create_calls_generate_tiles_with_correct_game_and_segment(): void
    {
        $capturedGame    = null;
        $capturedSegment = null;

        $this->mock(TileService::class)
            ->shouldReceive('generateTiles')
            ->once()
            ->andReturnUsing(function (Game $g, string $s) use (&$capturedGame, &$capturedSegment) {
                $capturedGame    = $g;
                $capturedSegment = $s;
                return $this->fakeTiles($g);
            });

        $returned = app(GameService::class)->getOrCreate('player-1', 'low', $this->campaign);

        $this->assertNotNull($capturedGame);
        $this->assertSame($returned->id, $capturedGame->id);
        $this->assertSame('low', $capturedSegment);
        $this->assertDatabaseCount('tiles', 25);
    }

    public function test_get_or_create_returns_refreshed_game_with_prize_id(): void
    {
        $prize = Prize::factory()->create([
            'campaign_id' => $this->campaign->id,
            'segment'     => 'low',
        ]);

        $this->mock(TileService::class)
            ->shouldReceive('generateTiles')
            ->once()
            ->andReturnUsing(function (Game $g) use ($prize) {
                $g->update(['prize_id' => $prize->id]);
                return $this->fakeTiles($g);
            });

        $game = app(GameService::class)->getOrCreate('player-1', 'low', $this->campaign);

        $this->assertSame($prize->id, $game->prize_id);
    }

    public function test_get_revealed_tiles_returns_only_revealed_tiles_with_prize(): void
    {
        $prize = Prize::factory()->create([
            'campaign_id' => $this->campaign->id,
            'segment'     => 'low',
        ]);

        $game = Game::factory()->create(['campaign_id' => $this->campaign->id]);
        $now  = now();

        Tile::insert([
            ['game_id' => $game->id, 'prize_id' => $prize->id, 'tile_index' => 0, 'is_revealed' => true,  'created_at' => $now, 'updated_at' => $now],
            ['game_id' => $game->id, 'prize_id' => null,       'tile_index' => 1, 'is_revealed' => true,  'created_at' => $now, 'updated_at' => $now],
            ['game_id' => $game->id, 'prize_id' => $prize->id, 'tile_index' => 2, 'is_revealed' => false, 'created_at' => $now, 'updated_at' => $now],
            ['game_id' => $game->id, 'prize_id' => null,       'tile_index' => 3, 'is_revealed' => false, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $result = app(GameService::class)->getRevealedTiles($game);

        $this->assertCount(1, $result);
        $this->assertSame(0, $result[0]['index']);
    }

    public function test_get_revealed_tiles_maps_tiles_to_index_and_image(): void
    {
        $prize = Prize::factory()->create([
            'campaign_id' => $this->campaign->id,
            'segment'     => 'low',
            'image'       => '/assets/1.png',
        ]);

        $game = Game::factory()->create(['campaign_id' => $this->campaign->id]);
        $now  = now();

        Tile::insert([
            ['game_id' => $game->id, 'prize_id' => $prize->id, 'tile_index' => 5,  'is_revealed' => true, 'created_at' => $now, 'updated_at' => $now],
            ['game_id' => $game->id, 'prize_id' => $prize->id, 'tile_index' => 12, 'is_revealed' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $result = app(GameService::class)->getRevealedTiles($game);

        $this->assertCount(2, $result);
        $this->assertSame(['index' => 5,  'image' => '/assets/1.png'], $result[0]);
        $this->assertSame(['index' => 12, 'image' => '/assets/1.png'], $result[1]);
    }
}
