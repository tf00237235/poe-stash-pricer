<?php

namespace App\Services\Poe;

use App\Models\PoeOauthToken;
use App\Services\Stash\GggItemNormalizer;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Calls GGG's official stash endpoints (PoE1 only — "Account Stashes" is
 * not documented for PoE2 at all). Requires a connected account via
 * PoeOAuthService; see that class for why this can't be used yet.
 */
class PoeStashApiService
{
    public function __construct(private PoeOAuthService $oauth) {}

    /** @return array<int, array{id: string, name: string, type: string}> */
    public function listStashes(string $league): array
    {
        $data = $this->request("/stash/{$league}");

        return array_map(
            fn (array $s) => ['id' => $s['id'], 'name' => $s['name'] ?? $s['id'], 'type' => $s['type'] ?? ''],
            $data['stashes'] ?? []
        );
    }

    /** @return array<int, array> normalized items, see GggItemNormalizer::normalize() */
    public function fetchStashItems(string $league, string $stashId): array
    {
        $data = $this->request("/stash/{$league}/{$stashId}");
        $rawItems = GggItemNormalizer::flattenItems($data['stash'] ?? $data);

        return array_map(fn (array $item) => GggItemNormalizer::normalize($item), $rawItems);
    }

    private function request(string $path): array
    {
        $token = $this->oauth->validToken();

        if (! $token) {
            throw new RuntimeException('尚未連結 PoE 帳號。');
        }

        $response = Http::withToken($token->access_token)
            ->withHeaders(['User-Agent' => $this->oauth->userAgent()])
            ->timeout(20)
            ->get(config('poe.oauth.api_base').$path);

        if ($response->failed()) {
            throw new RuntimeException("PoE API 要求失敗（HTTP {$response->status()}）：".$response->body());
        }

        return $response->json();
    }
}
