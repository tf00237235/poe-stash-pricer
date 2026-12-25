<?php

namespace App\Http\Controllers\Api;

use App\Enums\GameVersion;
use App\Http\Controllers\Controller;
use App\Services\PoeNinja\PoeNinjaClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class LeagueController extends Controller
{
    public function index(Request $request, PoeNinjaClient $client)
    {
        $game = GameVersion::from($request->validate(['game' => 'required|in:poe1,poe2'])['game']);

        $leagues = Cache::remember(
            "poe_ninja_leagues:{$game->value}",
            300,
            fn () => $client->leagues($game)
        );

        return response()->json(['leagues' => $leagues]);
    }
}
