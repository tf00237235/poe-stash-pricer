<?php

namespace App\Services\Stash;

use App\Enums\GameVersion;
use App\Models\StashImport;
use App\Services\PoeNinja\PriceCatalog;
use Illuminate\Support\Facades\DB;

/**
 * Orchestrates: build price catalog -> price items -> persist. Shared by
 * the manual-paste controller and (once usable) the OAuth sync controller
 * so every import path ends up with identically-priced rows.
 */
class StashImportService
{
    private const PRICED_FIELDS = [
        'category', 'icon', 'unit_chaos_value', 'unit_divine_value',
        'total_chaos_value', 'total_divine_value', 'matched', 'match_strategy',
    ];

    public function __construct(
        private PriceCatalog $catalog,
        private StashPricer $pricer,
    ) {}

    public function import(GameVersion $game, string $league, string $label, string $source, array $items): StashImport
    {
        $priced = $this->pricer->price($items, $this->catalog->build($game, $league));

        return DB::transaction(function () use ($game, $league, $label, $source, $priced) {
            $import = StashImport::create([
                'label' => $label,
                'game' => $game->value,
                'league' => $league,
                'source' => $source,
                'item_count' => count($priced),
                'matched_count' => collect($priced)->where('matched', true)->count(),
                'total_chaos_value' => collect($priced)->sum('total_chaos_value'),
                'total_divine_value' => collect($priced)->sum('total_divine_value'),
                'priced_at' => now(),
            ]);

            $import->items()->createMany($priced);

            return $import;
        });
    }

    public function reprice(StashImport $import): StashImport
    {
        $game = GameVersion::from($import->game);
        $catalog = $this->catalog->build($game, $import->league);

        $existingItems = $import->items()->get();

        $plain = $existingItems->map(fn ($item) => $item->only([
            'name', 'type_line', 'base_type', 'rarity', 'quantity', 'links',
            'gem_level', 'gem_quality', 'map_tier', 'corrupted', 'icon',
        ]))->values()->all();

        $priced = $this->pricer->price($plain, $catalog);

        return DB::transaction(function () use ($import, $existingItems, $priced) {
            foreach ($existingItems->values() as $index => $item) {
                $item->update(array_intersect_key($priced[$index], array_flip(self::PRICED_FIELDS)));
            }

            $import->update([
                'matched_count' => collect($priced)->where('matched', true)->count(),
                'total_chaos_value' => collect($priced)->sum('total_chaos_value'),
                'total_divine_value' => collect($priced)->sum('total_divine_value'),
                'priced_at' => now(),
            ]);

            return $import->fresh('items');
        });
    }
}
