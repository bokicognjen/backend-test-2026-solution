<?php

namespace Tests\Unit\Services;

use App\Models\Campaign;
use App\Models\Game;
use App\Models\Prize;
use App\Models\PrizeWin;
use App\Models\Tile;
use App\Services\TileService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TileServiceTest extends TestCase
{
    use RefreshDatabase;

    private TileService $service;
    private Campaign $campaign;
    private Game $game;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(TileService::class);

        $this->campaign = Campaign::factory()->create([
            'timezone' => 'UTC',
        ]);

        $this->game = Game::create([
            'campaign_id' => $this->campaign->id,
            'account' => 'test-account',
            'segment' => 'low',
        ]);
    }

    public function test_generate_tiles_throws_exception_when_no_prizes_available(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->service->generateTiles($this->game, 'low');
    }

    public function test_generate_tiles_creates_exactly_25_lazy_tiles(): void
    {
        $prize = $this->createPrize(segment: 'low');

        $tiles = $this->service->generateTiles($this->game, 'low');

        $this->assertCount(25, $tiles);
        $this->assertEquals($prize->id, $this->game->fresh()->prize_id);

        foreach ($tiles as $index => $tile) {
            $this->assertSame($this->game->id, $tile['game_id']);
            $this->assertNull($tile['prize_id']);
            $this->assertSame($index, $tile['tile_index']);
            $this->assertFalse($tile['is_revealed']);
        }
    }

    public function test_generate_tiles_respects_segment(): void
    {
        $lowPrize = $this->createPrize(segment: 'low');
        $this->createPrize(segment: 'high');

        $this->service->generateTiles($this->game, 'low');

        $this->assertEquals($lowPrize->id, $this->game->fresh()->prize_id);
    }

    public function test_generate_tiles_respects_daily_limit(): void
    {
        $cappedPrize = $this->createPrize(segment: 'low', dailyLimit: 1);
        $availablePrize = $this->createPrize(segment: 'low', image: '/available.jpg');

        PrizeWin::create([
            'prize_id' => $cappedPrize->id,
            'game_id' => $this->game->id,
        ]);

        $this->service->generateTiles($this->game, 'low');

        $this->assertEquals($availablePrize->id, $this->game->fresh()->prize_id);
    }

    public function test_flip_reveals_tile_assigns_prize_and_returns_image(): void
    {
        $winningPrize = $this->createPrize(segment: 'low', image: '/winning.jpg');

        $this->prepareGameWithEmptyTiles($winningPrize);

        $response = $this->service->flip($this->game, 0);

        $tile = Tile::where('game_id', $this->game->id)
            ->where('tile_index', 0)
            ->first();

        $this->assertTrue((bool) $tile->is_revealed);
        $this->assertNotNull($tile->prize_id);
        $this->assertSame($tile->prize->image, $response['tileImage']);
    }

    public function test_flip_cannot_reveal_already_revealed_tile(): void
    {
        $winningPrize = $this->createPrize(segment: 'low', image: '/winning.jpg');

        $this->prepareGameWithEmptyTiles($winningPrize);

        $this->service->flip($this->game, 0);

        $response = $this->service->flip($this->game, 0);

        $this->assertArrayHasKey('error', $response);
        $this->assertSame('This tile has already been revealed.', $response['error']);
    }

    public function test_flip_cannot_flip_finished_game(): void
    {
        $winningPrize = $this->createPrize(segment: 'low', image: '/winning.jpg');

        $this->prepareGameWithEmptyTiles($winningPrize);

        $this->game->update([
            'finished_at' => now(),
        ]);

        $response = $this->service->flip($this->game, 0);

        $this->assertArrayHasKey('error', $response);
        $this->assertSame('This game has already finished.', $response['error']);
    }

    public function test_flip_does_not_end_game_before_three_winning_images(): void
    {
        $winningPrize = $this->createPrize(segment: 'low', image: '/winning.jpg');

        $this->prepareGameWithEmptyTiles($winningPrize);

        $this->service->flip($this->game, 0);
        $this->service->flip($this->game, 1);

        $this->assertNull($this->game->fresh()->finished_at);
        $this->assertDatabaseCount('prize_wins', 0);
    }

    public function test_flip_does_not_allow_non_winning_image_to_appear_third_time(): void
    {
        $winningPrize = $this->createPrize(segment: 'low', image: '/winning.jpg');

        $fillerPrize = $this->createPrize(segment: 'low', image: '/filler.jpg');

        $otherPrize = $this->createPrize(segment: 'low', image: '/other.jpg');

        $this->prepareGameWithEmptyTiles($winningPrize);

        Tile::where('game_id', $this->game->id)->where('tile_index', 0)->update([
            'prize_id' => $fillerPrize->id,
            'is_revealed' => true,
        ]);

        Tile::where('game_id', $this->game->id)->where('tile_index', 1)->update([
            'prize_id' => $fillerPrize->id,
            'is_revealed' => true,
        ]);

        $response = $this->service->flip($this->game, 2);

        $this->assertNotSame('/filler.jpg', $response['tileImage']);

        $this->assertNull($this->game->fresh()->finished_at);
        $this->assertDatabaseCount('prize_wins', 0);
    }

    public function test_flip_ends_game_on_three_matching_winning_images(): void
    {
        $winningPrize = $this->createPrize(segment: 'low', image: '/winning.jpg');

        $this->prepareGameWithEmptyTiles($winningPrize);

        $this->service->flip($this->game, 0);
        $this->service->flip($this->game, 1);

        $response = $this->service->flip($this->game, 2);

        $this->assertArrayHasKey('message', $response);
        $this->assertSame('You won '.$winningPrize->name.'!', $response['message']);
        $this->assertNotNull($this->game->fresh()->finished_at);

        $this->assertDatabaseHas('prize_wins', [
            'game_id' => $this->game->id,
            'prize_id' => $winningPrize->id,
        ]);
    }

    public function test_flip_matches_by_image_not_prize_id(): void
    {
        $winningPrize = $this->createPrize(segment: 'low', image: '/shared-winning.jpg');

        $sameImagePrize = $this->createPrize(
            segment: 'low',
            image: '/shared-winning.jpg',
            name: 'Different Prize Same Image'
        );

        $this->prepareGameWithEmptyTiles($winningPrize);

        Tile::where('game_id', $this->game->id)->where('tile_index', 0)->update([
            'prize_id' => $winningPrize->id,
            'is_revealed' => true,
        ]);

        Tile::where('game_id', $this->game->id)->where('tile_index', 1)->update([
            'prize_id' => $sameImagePrize->id,
            'is_revealed' => true,
        ]);

        $response = $this->service->flip($this->game, 2);

        $this->assertArrayHasKey('message', $response);
        $this->assertNotNull($this->game->fresh()->finished_at);
    }

    public function test_flip_does_not_create_false_win_for_non_winning_image(): void
    {
        $winningPrize = $this->createPrize(segment: 'low', image: '/winning.jpg');
        $fillerPrize = $this->createPrize(segment: 'low', image: '/filler.jpg');

        $this->prepareGameWithEmptyTiles($winningPrize);

        Tile::where('game_id', $this->game->id)->where('tile_index', 0)->update([
            'prize_id' => $fillerPrize->id,
            'is_revealed' => true,
        ]);

        Tile::where('game_id', $this->game->id)->where('tile_index', 1)->update([
            'prize_id' => $fillerPrize->id,
            'is_revealed' => true,
        ]);

        $response = $this->service->flip($this->game, 2);

        $this->assertArrayNotHasKey('message', $response);
        $this->assertNull($this->game->fresh()->finished_at);
        $this->assertDatabaseCount('prize_wins', 0);
    }

    private function prepareGameWithEmptyTiles(Prize $winningPrize): void
    {
        $this->game->update([
            'prize_id' => $winningPrize->id,
        ]);

        Tile::insert(
            collect(range(0, 24))->map(fn (int $index) => [
                'game_id' => $this->game->id,
                'prize_id' => null,
                'tile_index' => $index,
                'is_revealed' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all()
        );
    }

    private function createPrize(
        string $segment = 'low',
        ?string $image = null,
        ?int $dailyLimit = null,
        string $name = 'Prize'
    ): Prize {
        return Prize::create([
            'campaign_id' => $this->campaign->id,
            'segment' => $segment,
            'name' => $name.' '.uniqid(),
            'image' => $image ?? '/assets/'.uniqid('prize_').'.jpg',
            'weight' => 1,
            'daily_limit' => $dailyLimit,
            'starts_at' => null,
            'ends_at' => null,
        ]);
    }
}
