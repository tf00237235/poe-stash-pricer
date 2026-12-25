<?php

namespace App\Http\Controllers;

use App\Enums\GameVersion;
use App\Models\StashImport;
use App\Services\Stash\StashImportService;
use App\Services\Stash\StashJsonParser;
use App\Services\Stash\StashTextParser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class StashImportController extends Controller
{
    public function store(Request $request, StashImportService $importer): RedirectResponse
    {
        $data = $request->validate([
            'game' => 'required|in:poe1,poe2',
            'league' => 'required|string|max:100',
            'label' => 'nullable|string|max:150',
            'mode' => 'required|in:text,json',
            'payload' => 'required|string',
        ]);

        try {
            $items = $data['mode'] === 'json'
                ? StashJsonParser::parse($data['payload'])
                : StashTextParser::parse($data['payload']);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['payload' => $e->getMessage()]);
        }

        $game = GameVersion::from($data['game']);
        $label = $data['label'] ?: ($game->label().' - '.$data['league'].' - '.now()->format('Y-m-d H:i'));

        $import = $importer->import($game, $data['league'], $label, 'manual_'.$data['mode'], $items);

        return redirect()->route('home', ['import' => $import->id]);
    }

    public function reprice(StashImport $import, StashImportService $importer): RedirectResponse
    {
        $importer->reprice($import);

        return redirect()->route('home', ['import' => $import->id]);
    }

    public function destroy(StashImport $import): RedirectResponse
    {
        $import->delete();

        return redirect()->route('home');
    }
}
