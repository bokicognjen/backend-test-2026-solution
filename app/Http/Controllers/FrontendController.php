<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Services\GameService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FrontendController extends Controller
{
    public function __construct(private GameService $gameService) {}

    public function loadCampaign(Request $request, Campaign $campaign): View
    {
        $campaignNow = now()->setTimezone($campaign->timezone);

        if ($campaign->starts_at && $campaignNow->lt($campaign->starts_at)) {
            return view('frontend.index', [
                'config' => json_encode(['message' => 'Campaign has not started yet']),
            ]);
        }

        if ($campaign->ends_at && $campaignNow->gt($campaign->ends_at)) {
            return view('frontend.index', [
                'config' => json_encode(['message' => 'Campaign has ended']),
            ]);
        }

        if (! $request->filled('a')) {
            return view('frontend.index', [
                'config' => json_encode(['message' => 'Invalid or missing account.']),
            ]);
        }

        $account  = $request->input('a');
        $segment  = $request->input('segment', 'low');

        try {
            $game = $this->gameService->getOrCreate($account, $segment, $campaign);
        } catch (ModelNotFoundException) {
            return view('frontend.index', [
                'config' => json_encode([
                    'message' => 'No prizes available today, please try again tomorrow.',
                ]),
            ]);
        }

        $revealedTiles = $this->gameService->getRevealedTiles($game);

        $config = json_encode([
            'apiPath'       => '/api/flip',
            'gameId'        => $game->id,
            'revealedTiles' => $revealedTiles,
        ]);

        return view('frontend.index', ['config' => $config]);
    }

    public function placeholder(): View
    {
        return view('frontend.placeholder');
    }
}
