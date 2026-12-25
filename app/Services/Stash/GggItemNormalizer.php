<?php

namespace App\Services\Stash;

/**
 * Normalizes a single item object from GGG's official stash/character JSON
 * shape (https://www.pathofexile.com/developer/docs/reference#type-Item)
 * into the flat array our pricer and stash_items table use. Shared by the
 * manual JSON-paste parser and the OAuth stash sync service, so both
 * produce identical rows.
 */
class GggItemNormalizer
{
    private const FRAME_TYPE_RARITY = [
        0 => 'Normal',
        1 => 'Magic',
        2 => 'Rare',
        3 => 'Unique',
        4 => 'Gem',
        5 => 'Currency',
        6 => 'DivinationCard',
        9 => 'Relic',
    ];

    public static function normalize(array $item): array
    {
        $name = self::stripMarkup($item['name'] ?? '');
        $typeLine = self::stripMarkup($item['typeLine'] ?? '');
        $properties = self::propertyMap($item['properties'] ?? []);

        return [
            'name' => $name !== '' ? $name : null,
            'type_line' => $typeLine !== '' ? $typeLine : null,
            'base_type' => $item['baseType'] ?? ($typeLine !== '' ? $typeLine : null),
            'rarity' => self::rarity($item),
            'quantity' => (int) ($item['stackSize'] ?? 1),
            'links' => self::maxLinks($item['sockets'] ?? []),
            'gem_level' => self::propertyInt($properties, 'Level'),
            'gem_quality' => self::propertyInt($properties, 'Quality'),
            'map_tier' => self::propertyInt($properties, 'Map Tier'),
            'corrupted' => (bool) ($item['corrupted'] ?? false),
            'icon' => $item['icon'] ?? null,
        ];
    }

    /** Recursively flattens a stash tab (or array of tabs), descending into folder sub-tabs, into a flat item list. */
    public static function flattenItems(array|null $stashOrList): array
    {
        if ($stashOrList === null) {
            return [];
        }

        // A bare list of items (no "items" wrapper) is passed through as-is.
        if (array_is_list($stashOrList) && self::looksLikeItemList($stashOrList)) {
            return $stashOrList;
        }

        if (array_is_list($stashOrList)) {
            $items = [];
            foreach ($stashOrList as $entry) {
                array_push($items, ...self::flattenItems($entry));
            }

            return $items;
        }

        // GGG's "list tabs" response wraps everything in a top-level "stashes" array.
        if (isset($stashOrList['stashes']) && is_array($stashOrList['stashes'])) {
            return self::flattenItems($stashOrList['stashes']);
        }

        $items = $stashOrList['items'] ?? [];
        foreach ($stashOrList['children'] ?? [] as $child) {
            array_push($items, ...self::flattenItems($child));
        }

        return $items;
    }

    private static function looksLikeItemList(array $list): bool
    {
        $first = $list[0] ?? null;

        return is_array($first) && (array_key_exists('typeLine', $first) || array_key_exists('baseType', $first));
    }

    private static function rarity(array $item): ?string
    {
        if (isset($item['rarity']) && is_string($item['rarity'])) {
            return $item['rarity'];
        }

        if (isset($item['frameType']) && is_int($item['frameType'])) {
            return self::FRAME_TYPE_RARITY[$item['frameType']] ?? null;
        }

        return null;
    }

    private static function maxLinks(array $sockets): ?int
    {
        if ($sockets === []) {
            return null;
        }

        $groups = [];
        foreach ($sockets as $socket) {
            $group = $socket['group'] ?? 0;
            $groups[$group] = ($groups[$group] ?? 0) + 1;
        }

        return max($groups);
    }

    /** @return array<string, string> property name => first value's text, e.g. "Level" => "20 (Max)" */
    private static function propertyMap(array $properties): array
    {
        $map = [];
        foreach ($properties as $property) {
            $name = $property['name'] ?? null;
            $value = $property['values'][0][0] ?? null;
            if ($name !== null && $value !== null) {
                $map[$name] = (string) $value;
            }
        }

        return $map;
    }

    private static function propertyInt(array $properties, string $name): ?int
    {
        if (! isset($properties[$name])) {
            return null;
        }

        return preg_match('/-?\d+/', $properties[$name], $m) ? (int) $m[0] : null;
    }

    private static function stripMarkup(string $value): string
    {
        // Legacy item text can carry <<set:MS>><<set:M>> style colour/markup tags.
        return trim(preg_replace('/<<[^>]*>>/', '', $value));
    }
}
