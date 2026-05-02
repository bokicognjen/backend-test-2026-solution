<?php

namespace App\Services;

use App\Models\Game;
use App\Models\Prize;
use App\Models\PrizeWin;
use App\Models\Tile;
use Illuminate\Support\Facades\DB;

class TileService
{
    public function generateTiles(Game $game, string $segment): array
    {
        $winningPrize = $this->selectWeightedPrize($game->campaign_id, $segment);

        $game->update([
            'prize_id' => $winningPrize->id,
        ]);

        $now = now();

        return collect(range(0, 24))->map(fn ($index) => [
            'game_id' => $game->id,
            'prize_id' => null,
            'tile_index' => $index,
            'is_revealed' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();
    }

    public function flip(Game $game, int $tileIndex): array
    {
        return DB::transaction(function () use ($game, $tileIndex) {
            $game = Game::whereKey($game->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($game->finished_at) {
                return ['error' => 'This game has already finished.'];
            }

            $tile = Tile::where('game_id', $game->id)
                ->where('tile_index', $tileIndex)
                ->lockForUpdate()
                ->firstOrFail();

            if ($tile->is_revealed) {
                return ['error' => 'This tile has already been revealed.'];
            }

            $revealedPrize = $this->selectRevealPrize($game);

            $tile->update([
                'prize_id' => $revealedPrize->id,
                'is_revealed' => true,
            ]);

            $matchCount = $this->countRevealedByImage($game, $revealedPrize->image);

            $response = [
                'tileImage' => $revealedPrize->image,
            ];

            $winningPrize = Prize::whereKey($game->prize_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($matchCount === 3 && $revealedPrize->image === $winningPrize->image) {
                if (! $this->canPrizeBeWonToday($winningPrize)) {
                    return [
                        'tileImage' => $revealedPrize->image,
                        'error' => 'This prize is no longer available today.',
                    ];
                }

                $game->update([
                    'finished_at' => now(),
                ]);

                PrizeWin::create([
                    'prize_id' => $winningPrize->id,
                    'game_id' => $game->id,
                ]);

                $response['message'] = 'You won '.$winningPrize->name.'!';
            }

            return $response;
        });
    }

    private function selectRevealPrize(Game $game): Prize
    {
        $winningPrize = Prize::findOrFail($game->prize_id);
        $winningImage = $winningPrize->image;

        $revealedImageCounts = $this->getRevealedImageCounts($game);

        $winningImageCount = (int) ($revealedImageCounts[$winningImage] ?? 0);

        $revealedTotal = $revealedImageCounts->sum();
        $remainingTiles = 25 - $revealedTotal;

        if ($winningImageCount < 3 && $remainingTiles <= (3 - $winningImageCount)) {
            return $winningPrize;
        }

        $blockedImages = [];

        foreach ($revealedImageCounts as $image => $count) {
            $maxAllowed = $image === $winningImage ? 3 : 2;

            if ($count >= $maxAllowed) {
                $blockedImages[] = $image;
            }
        }

        $query = $this->activePrizeQuery($game->campaign_id);

        if ($blockedImages) {
            $query->whereNotIn('image', $blockedImages);
        }

        $prize = $query
            ->orderByRaw('-LOG(RAND()) / weight')
            ->first();

        return $prize ?? $winningPrize;
    }

    private function selectWeightedPrize(int $campaignId, string $segment): Prize
    {
        return $this->activePrizeQuery($campaignId)
            ->where('segment', $segment)
            ->where(function ($query) {
                $query->whereNull('daily_limit')
                    ->orWhereRaw(
                        'daily_limit > (
                            SELECT COUNT(*)
                            FROM prize_wins
                            WHERE prize_id = prizes.id
                            AND DATE(created_at) = CURDATE()
                        )'
                    );
            })
            ->orderByRaw('-LOG(RAND()) / weight')
            ->firstOrFail();
    }

    private function activePrizeQuery(int $campaignId)
    {
        return Prize::where('campaign_id', $campaignId)
            ->where('weight', '>', 0)
            ->where(function ($query) {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            });
    }

    private function getRevealedImageCounts(Game $game)
    {
        return Tile::where('game_id', $game->id)
            ->where('is_revealed', true)
            ->whereNotNull('prize_id')
            ->join('prizes', 'tiles.prize_id', '=', 'prizes.id')
            ->select('prizes.image', DB::raw('COUNT(*) as count'))
            ->groupBy('prizes.image')
            ->pluck('count', 'prizes.image');
    }

    private function countRevealedByImage(Game $game, string $image): int
    {
        return Tile::where('game_id', $game->id)
            ->where('is_revealed', true)
            ->whereNotNull('prize_id')
            ->join('prizes', 'tiles.prize_id', '=', 'prizes.id')
            ->where('prizes.image', $image)
            ->count();
    }

    private function canPrizeBeWonToday(Prize $prize): bool
    {
        if ($prize->daily_limit === null) {
            return true;
        }

        $winsToday = PrizeWin::where('prize_id', $prize->id)
            ->whereDate('created_at', today())
            ->count();

        return $winsToday < $prize->daily_limit;
    }
}
