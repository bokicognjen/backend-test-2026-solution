<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\Game;
use App\Models\Tile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class GameService
{
    public function __construct(private TileService $tileService) {}

    public function getOrCreate(string $account, string $segment, Campaign $campaign): Game
    {
        $game = Game::where('campaign_id', $campaign->id)
            ->where('account', $account)
            ->where('segment', $segment)
            ->whereNull('finished_at')
            ->first();

        if ($game) {
            return $game;
        }

        try {
            return DB::transaction(function () use ($account, $segment, $campaign) {
                $game = Game::create([
                    'campaign_id' => $campaign->id,
                    'account'     => $account,
                    'segment'     => $segment,
                ]);

                Tile::insert(
                    $this->tileService->generateTiles($game, $segment)
                );

                return $game->refresh();
            });
        } catch (UniqueConstraintViolationException) {
            return Game::where('campaign_id', $campaign->id)
                ->where('account', $account)
                ->where('segment', $segment)
                ->whereNull('finished_at')
                ->firstOrFail();
        }
    }

    public function getRevealedTiles(Game $game): array
    {
        return $game->tiles()
            ->where('is_revealed', true)
            ->whereNotNull('prize_id')
            ->with('prize')
            ->get()
            ->map(fn (Tile $tile) => [
                'index' => $tile->tile_index,
                'image' => $tile->prize?->image,
            ])
            ->all();
    }
}
