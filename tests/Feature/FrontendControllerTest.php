<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Game;
use App\Services\GameService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class FrontendControllerTest extends TestCase
{
    use RefreshDatabase;

    private function activeCampaign(array $overrides = []): Campaign
    {
        return Campaign::factory()->create(array_merge([
            'starts_at' => null,
            'ends_at'   => null,
        ], $overrides));
    }

    private function decodeConfig(TestResponse $response): array
    {
        return json_decode($response->viewData('config'), true);
    }

    public function test_campaign_not_started_returns_message(): void
    {
        $campaign = Campaign::factory()->create([
            'starts_at' => now()->addDay(),
            'ends_at'   => now()->addDays(7),
        ]);

        $response = $this->get('/' . $campaign->slug);

        $response->assertViewIs('frontend.index');
        $this->assertSame('Campaign has not started yet', $this->decodeConfig($response)['message']);
    }

    public function test_campaign_ended_returns_message(): void
    {
        $campaign = Campaign::factory()->create([
            'starts_at' => now()->subDays(7),
            'ends_at'   => now()->subDay(),
        ]);

        $response = $this->get('/' . $campaign->slug);

        $response->assertViewIs('frontend.index');
        $this->assertSame('Campaign has ended', $this->decodeConfig($response)['message']);
    }

    public function test_missing_account_parameter_returns_message(): void
    {
        $campaign = $this->activeCampaign();

        $response = $this->get('/' . $campaign->slug);

        $response->assertViewIs('frontend.index');
        $this->assertSame('Invalid or missing account.', $this->decodeConfig($response)['message']);
    }

    public function test_valid_request_calls_get_or_create_with_correct_account_segment_and_campaign(): void
    {
        $campaign = $this->activeCampaign();
        $game     = Game::factory()->create(['campaign_id' => $campaign->id]);

        $mock = $this->mock(GameService::class);
        $mock->shouldReceive('getOrCreate')
            ->once()
            ->withArgs(fn ($account, $segment, $c) =>
                $account === 'player-1' &&
                $segment  === 'med' &&
                $c->id    === $campaign->id
            )
            ->andReturn($game);
        $mock->shouldReceive('getRevealedTiles')->andReturn([]);

        $response = $this->get('/' . $campaign->slug . '?a=player-1&segment=med');

        $response->assertViewIs('frontend.index');
    }

    public function test_missing_segment_defaults_to_low(): void
    {
        $campaign = $this->activeCampaign();
        $game     = Game::factory()->create(['campaign_id' => $campaign->id]);

        $mock = $this->mock(GameService::class);
        $mock->shouldReceive('getOrCreate')
            ->once()
            ->withArgs(fn ($account, $segment) => $segment === 'low')
            ->andReturn($game);
        $mock->shouldReceive('getRevealedTiles')->andReturn([]);

        $response = $this->get('/' . $campaign->slug . '?a=player-1');

        $response->assertViewIs('frontend.index');
    }

    public function test_valid_request_returns_config_with_api_path_game_id_and_revealed_tiles(): void
    {
        $campaign      = $this->activeCampaign();
        $game          = Game::factory()->create(['campaign_id' => $campaign->id]);
        $revealedTiles = [['index' => 3, 'image' => '/assets/1.png']];

        $mock = $this->mock(GameService::class);
        $mock->shouldReceive('getOrCreate')->andReturn($game);
        $mock->shouldReceive('getRevealedTiles')->andReturn($revealedTiles);

        $response = $this->get('/' . $campaign->slug . '?a=player-1');

        $response->assertViewIs('frontend.index');
        $config = $this->decodeConfig($response);

        $this->assertSame('/api/flip', $config['apiPath']);
        $this->assertSame($game->id, $config['gameId']);
        $this->assertSame($revealedTiles, $config['revealedTiles']);
    }

    public function test_get_or_create_throwing_model_not_found_returns_no_prizes_message(): void
    {
        $campaign = $this->activeCampaign();

        $mock = $this->mock(GameService::class);
        $mock->shouldReceive('getOrCreate')
            ->andThrow(new ModelNotFoundException());

        $response = $this->get('/' . $campaign->slug . '?a=player-1');

        $response->assertViewIs('frontend.index');
        $this->assertSame(
            'No prizes available today, please try again tomorrow.',
            $this->decodeConfig($response)['message']
        );
    }
}
