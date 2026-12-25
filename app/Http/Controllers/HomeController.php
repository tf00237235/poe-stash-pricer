<?php

namespace App\Http\Controllers;

use App\Models\PoeOauthToken;
use App\Models\StashImport;
use App\Services\Poe\PoeOAuthService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request, PoeOAuthService $oauth)
    {
        $imports = StashImport::latest()->get();

        $selected = $request->integer('import')
            ? $imports->firstWhere('id', $request->integer('import'))
            : $imports->first();

        $selected?->load('items');

        return view('home', [
            'imports' => $imports,
            'selected' => $selected,
            'oauthConfigured' => $oauth->isConfigured(),
            'poeAccountName' => optional(PoeOauthToken::first())->account_name,
        ]);
    }
}
