<?php

namespace App\Services\Poe;

use App\Models\PoeOauthToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * OAuth 2.0 Authorization Code + PKCE flow against GGG's official API
 * (https://www.pathofexile.com/developer/docs/authorization). Inactive
 * until POE_CLIENT_ID is set — new third-party app registrations are
 * closed as of this writing, so there is currently no way to obtain one.
 * Wired up fully so it needs no further code once an application is
 * approved: drop the credentials into .env and "連結 PoE 帳號" starts working.
 */
class PoeOAuthService
{
    public function isConfigured(): bool
    {
        return filled(config('poe.oauth.client_id'));
    }

    /** @return array{url: string, state: string, code_verifier: string} */
    public function buildAuthorizationRequest(): array
    {
        $state = Str::random(32);
        $codeVerifier = Str::random(64);
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        $query = http_build_query([
            'client_id' => config('poe.oauth.client_id'),
            'response_type' => 'code',
            'scope' => implode(' ', config('poe.oauth.scopes')),
            'state' => $state,
            'redirect_uri' => config('poe.oauth.redirect_uri'),
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);

        return [
            'url' => config('poe.oauth.authorize_url').'?'.$query,
            'state' => $state,
            'code_verifier' => $codeVerifier,
        ];
    }

    public function exchangeCodeForToken(string $code, string $codeVerifier): PoeOauthToken
    {
        $payload = array_filter([
            'client_id' => config('poe.oauth.client_id'),
            'client_secret' => config('poe.oauth.client_secret'),
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => config('poe.oauth.redirect_uri'),
            'code_verifier' => $codeVerifier,
        ]);

        return $this->storeTokenResponse($this->requestToken($payload));
    }

    public function refresh(PoeOauthToken $token): PoeOauthToken
    {
        if (! $token->refresh_token) {
            throw new RuntimeException('沒有 refresh token，請重新連結 PoE 帳號。');
        }

        $payload = array_filter([
            'client_id' => config('poe.oauth.client_id'),
            'client_secret' => config('poe.oauth.client_secret'),
            'grant_type' => 'refresh_token',
            'refresh_token' => $token->refresh_token,
        ]);

        return $this->storeTokenResponse($this->requestToken($payload));
    }

    /** Returns a usable access token, refreshing first if it has expired. */
    public function validToken(): ?PoeOauthToken
    {
        $token = PoeOauthToken::first();

        if (! $token) {
            return null;
        }

        return $token->isExpired() ? $this->refresh($token) : $token;
    }

    private function requestToken(array $payload): array
    {
        $response = Http::asForm()
            ->withHeaders(['User-Agent' => $this->userAgent()])
            ->post(config('poe.oauth.token_url'), $payload);

        if ($response->failed()) {
            throw new RuntimeException('向 PoE 換取 token 失敗：'.$response->body());
        }

        return $response->json();
    }

    private function storeTokenResponse(array $data): PoeOauthToken
    {
        $token = PoeOauthToken::first() ?? new PoeOauthToken;

        $token->fill([
            'account_name' => $data['username'] ?? $token->account_name,
            'access_token' => $data['access_token'],
            'refresh_token' => $data['refresh_token'] ?? $token->refresh_token,
            'expires_at' => now()->addSeconds((int) ($data['expires_in'] ?? 0)),
            'scope' => $data['scope'] ?? null,
        ])->save();

        return $token;
    }

    public function userAgent(): string
    {
        return sprintf(
            'OAuth %s/1.0 (contact: personal-use-tool)',
            config('poe.oauth.client_id') ?: 'unconfigured'
        );
    }
}
