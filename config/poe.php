<?php

return [
    /*
    |--------------------------------------------------------------------------
    | GGG OAuth (official stash API, PoE1 only)
    |--------------------------------------------------------------------------
    |
    | New third-party OAuth application registrations are currently closed on
    | pathofexile.com/developer. Leave client_id empty to keep the "連結 PoE
    | 帳號" feature hidden; fill it in once an application is approved and
    | this starts working without further code changes.
    |
    */
    'oauth' => [
        'client_id' => env('POE_CLIENT_ID'),
        'client_secret' => env('POE_CLIENT_SECRET'), // only needed for a confidential client
        'redirect_uri' => env('POE_REDIRECT_URI', 'http://127.0.0.1:8000/poe/callback'),
        'authorize_url' => 'https://www.pathofexile.com/oauth/authorize',
        'token_url' => 'https://www.pathofexile.com/oauth/token',
        'api_base' => 'https://api.pathofexile.com',
        'scopes' => ['account:profile', 'account:stashes'],
    ],

    /*
    |--------------------------------------------------------------------------
    | poe.ninja economy API (public, no auth)
    |--------------------------------------------------------------------------
    */
    'ninja' => [
        'base_url' => [
            'poe1' => 'https://poe.ninja/poe1/api/economy',
            'poe2' => 'https://poe.ninja/poe2/api/economy',
        ],
        // Matches poe.ninja's own refresh cadence so we don't poll for nothing.
        'cache_ttl' => [
            'poe1' => 900,
            'poe2' => 3600,
        ],
        'user_agent' => 'poe-stash-pricer/1.0 (personal stash pricing tool)',
    ],
];
