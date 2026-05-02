<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Services\TileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GameController extends Controller
{
    public function __construct(private TileService $tileService) {}

    public function flip(Request $request): JsonResponse
    {
        $request->validate([
            'gameId'    => ['required', 'integer', 'exists:games,id'],
            'tileIndex' => ['required', 'integer', 'between:0,24'],
        ]);

        $game = Game::findOrFail($request->integer('gameId'));

        if ($game->finished_at !== null) {
            return response()->json(['error' => 'This game has already ended.'], 422);
        }

        $result = $this->tileService->flip($game, $request->integer('tileIndex'));

        if (isset($result['error'])) {
            return response()->json(['error' => $result['error']], 422);
        }

        return response()->json($result);
    }
}
