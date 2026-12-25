<?php

namespace App\Http\Controllers\Poe;

use App\Enums\GameVersion;
use App\Http\Controllers\Controller;
use App\Services\Poe\PoeOAuthService;
use App\Services\Poe\PoeStashApiService;
use App\Services\Stash\StashImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * "連結 PoE 帳號" flow. Every action aborts with 503 while
 * config('poe.oauth.client_id') is empty — see config/poe.php for why.
 */
class OAuthController extends Controller
{
    private function ensureConfigured(PoeOAuthService $oauth): void
    {
        if (! $oauth->isConfigured()) {
            throw new HttpException(503, '尚未設定 PoE OAuth 憑證（POE_CLIENT_ID），無法使用自動同步。請改用手動貼上匯入。');
        }
    }

    public function connect(PoeOAuthService $oauth): RedirectResponse
    {
        $this->ensureConfigured($oauth);

        $auth = $oauth->buildAuthorizationRequest();
        session(['poe_oauth_state' => $auth['state'], 'poe_oauth_verifier' => $auth['code_verifier']]);

        return redirect($auth['url']);
    }

    public function callback(Request $request, PoeOAuthService $oauth): RedirectResponse
    {
        $this->ensureConfigured($oauth);

        $request->validate(['state' => 'required', 'code' => 'required']);

        if ($request->string('state') !== session('poe_oauth_state')) {
            return redirect()->route('home')->withErrors(['poe' => 'OAuth state 不符，請重新連結。']);
        }

        $oauth->exchangeCodeForToken($request->string('code'), session('poe_oauth_verifier'));
        session()->forget(['poe_oauth_state', 'poe_oauth_verifier']);

        return redirect()->route('home')->with('status', '已連結 PoE 帳號。');
    }

    public function stashes(Request $request, PoeOAuthService $oauth, PoeStashApiService $stashApi)
    {
        $this->ensureConfigured($oauth);
        $data = $request->validate(['league' => 'required|string']);

        return response()->json(['stashes' => $stashApi->listStashes($data['league'])]);
    }

    public function sync(Request $request, PoeOAuthService $oauth, PoeStashApiService $stashApi, StashImportService $importer): RedirectResponse
    {
        $this->ensureConfigured($oauth);

        $data = $request->validate([
            'league' => 'required|string',
            'stash_ids' => 'required|array|min:1',
            'stash_ids.*' => 'string',
        ]);

        $items = [];
        foreach ($data['stash_ids'] as $stashId) {
            array_push($items, ...$stashApi->fetchStashItems($data['league'], $stashId));
        }

        $import = $importer->import(
            GameVersion::Poe1,
            $data['league'],
            'PoE1 同步 - '.now()->format('Y-m-d H:i'),
            'oauth',
            $items
        );

        return redirect()->route('home', ['import' => $import->id]);
    }
}
