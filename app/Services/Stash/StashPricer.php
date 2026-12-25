<?php

namespace App\Services\Stash;

use App\Services\PoeNinja\PriceCatalog;

/**
 * Matches normalized stash items (see GggItemNormalizer/StashTextParser)
 * against a built PriceCatalog index and attaches chaos/divine values.
 * Matching is name-first, falling back to type_line (covers currency,
 * whose GGG item has no "name") and finally the dedicated BaseType
 * category for plain rare/magic/normal gear. Items with no catalog match
 * (most rares — poe.ninja doesn't bulk-price individual rare rolls) are
 * returned with matched=false rather than guessed at.
 */
class StashPricer
{
    public function price(array $items, array $catalog): array
    {
        return array_map(fn (array $item) => $this->priceItem($item, $catalog), $items);
    }

    private function priceItem(array $item, array $catalog): array
    {
        $candidates = $this->findCandidates($item, $catalog);
        $best = $candidates !== [] ? $this->pickBest($candidates, $item) : null;

        $quantity = max(1, (int) ($item['quantity'] ?? 1));
        $unitChaos = $best['chaos_value'] ?? null;
        $unitDivine = $best['divine_value'] ?? null;

        return array_merge($item, [
            'category' => $best['category'] ?? $item['rarity'] ?? 'Unknown',
            'icon' => $item['icon'] ?? $best['icon'] ?? null,
            'unit_chaos_value' => $unitChaos,
            'unit_divine_value' => $unitDivine,
            'total_chaos_value' => $unitChaos !== null ? $unitChaos * $quantity : null,
            'total_divine_value' => $unitDivine !== null ? $unitDivine * $quantity : null,
            'matched' => $best !== null,
            'match_strategy' => $best['_strategy'] ?? null,
        ]);
    }

    private function findCandidates(array $item, array $catalog): array
    {
        foreach (['name', 'type_line'] as $strategy) {
            $key = PriceCatalog::matchKey($item[$strategy] ?? null);
            if ($key !== '' && ! empty($catalog['by_name'][$key])) {
                return array_map(fn ($c) => $c + ['_strategy' => $strategy], $catalog['by_name'][$key]);
            }
        }

        $baseKey = PriceCatalog::matchKey($item['base_type'] ?? null);
        if ($baseKey !== '' && ! empty($catalog['by_base_type'][$baseKey])) {
            return array_map(fn ($c) => $c + ['_strategy' => 'base_type'], $catalog['by_base_type'][$baseKey]);
        }

        return [];
    }

    private function pickBest(array $candidates, array $item): array
    {
        if (count($candidates) === 1) {
            return $candidates[0];
        }

        $pool = $candidates;

        $filtered = array_values(array_filter(
            $pool,
            fn ($c) => ($c['corrupted'] ?? null) === null || $c['corrupted'] === ($item['corrupted'] ?? false)
        ));
        if ($filtered !== []) {
            $pool = $filtered;
        }

        if (($item['gem_level'] ?? null) !== null) {
            usort($pool, fn ($a, $b) => abs(($a['gem_level'] ?? 0) - $item['gem_level']) <=> abs(($b['gem_level'] ?? 0) - $item['gem_level']));

            return $pool[0];
        }

        if (($item['links'] ?? null) !== null) {
            $byLinks = array_values(array_filter($pool, fn ($c) => ($c['links'] ?? null) === $item['links']));
            if ($byLinks !== []) {
                return $byLinks[0];
            }
        }

        usort($pool, fn ($a, $b) => ($b['listing_count'] ?? 0) <=> ($a['listing_count'] ?? 0));

        return $pool[0];
    }
}
