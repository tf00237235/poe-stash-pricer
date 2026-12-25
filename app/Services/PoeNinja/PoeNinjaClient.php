<?php

namespace App\Services\PoeNinja;

use App\Enums\GameVersion;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin wrapper around poe.ninja's public economy API
 * (https://poe.ninja/docs/api). No auth required.
 */
class PoeNinjaClient
{
    public function leagues(GameVersion $game): array
    {
        $response = $this->get($game, '/leagues');

        return $response ?? [];
    }

    public function exchangeOverview(GameVersion $game, string $league, string $type): ?array
    {
        return $this->get($game, '/exchange/current/overview', [
            'league' => $league,
            'type' => $type,
        ]);
    }

    public function itemOverview(GameVersion $game, string $league, string $type): ?array
    {
        return $this->get($game, '/stash/current/item/overview', [
            'league' => $league,
            'type' => $type,
        ]);
    }

    /** PoE 1 only; PoE 2 currency is served through the exchange overview. */
    public function currencyOverview(GameVersion $game, string $league, string $type): ?array
    {
        return $this->get($game, '/stash/current/currency/overview', [
            'league' => $league,
            'type' => $type,
        ]);
    }

    private function get(GameVersion $game, string $path, array $query = []): ?array
    {
        $baseUrl = config("poe.ninja.base_url.{$game->value}");

        $response = Http::withHeaders([
                'User-Agent' => config('poe.ninja.user_agent'),
            ])
            ->timeout(15)
            ->retry(2, 500)
            ->get($baseUrl.$path, $query);

        if ($response->notFound()) {
            // poe.ninja returns 404 for a league/type combination it doesn't have.
            return null;
        }

        if ($response->failed()) {
            Log::warning('poe.ninja request failed', [
                'url' => $baseUrl.$path,
                'query' => $query,
                'status' => $response->status(),
            ]);

            return null;
        }

        return $response->json();
    }
}
