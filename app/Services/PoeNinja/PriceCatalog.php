<?php

namespace App\Services\PoeNinja;

use App\Enums\GameVersion;
use Illuminate\Support\Facades\Cache;

/**
 * Builds a normalized, name-indexed price catalog for a game+league by
 * merging poe.ninja's item-overview, currency-overview (PoE1 only) and
 * exchange-overview endpoints (one HTTP call per category — poe.ninja has
 * no "everything" endpoint). Results are cached to match poe.ninja's own
 * refresh cadence, see config('poe.ninja.cache_ttl').
 */
class PriceCatalog
{
    public function __construct(private PoeNinjaClient $client) {}

    public function build(GameVersion $game, string $league): array
    {
        $ttl = config("poe.ninja.cache_ttl.{$game->value}");

        return Cache::remember(
            "poe_ninja_catalog:{$game->value}:{$league}",
            $ttl,
            fn () => $this->fetchAll($game, $league)
        );
    }

    /** Lowercases, strips punctuation, collapses whitespace — used both when building and looking up the index. */
    public static function matchKey(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $value = mb_strtolower($value);
        $value = preg_replace("/['’\"]/u", '', $value);
        $value = preg_replace('/[^a-z0-9]+/u', ' ', $value);

        return trim($value);
    }

    private function fetchAll(GameVersion $game, string $league): array
    {
        $entries = [];

        // PoE1's currency-overview responses carry a currencyDetails[] list whose
        // tradeId matches exchange-overview's bare line ids 1:1 (e.g. "exalted" ->
        // "Exalted Orb") — harvest it first so exchange lines below can resolve a
        // real name instead of a guessed one. Fetched before anything else needs it.
        $tradeNames = [];
        foreach (PriceCategories::currency($game) as $type) {
            if ($data = $this->client->currencyOverview($game, $league, $type)) {
                foreach ($data['currencyDetails'] ?? [] as $detail) {
                    if (! empty($detail['tradeId'])) {
                        $tradeNames[$detail['tradeId']] = ['name' => $detail['name'] ?? null, 'icon' => $detail['icon'] ?? null];
                    }
                }
                array_push($entries, ...$this->normalizeCurrencyOverview($type, $data));
            }
        }

        foreach (PriceCategories::items($game) as $type) {
            if ($data = $this->client->itemOverview($game, $league, $type)) {
                array_push($entries, ...$this->normalizeItemOverview($game, $type, $data));
            }
        }

        // Common bulk currency (Chaos, Divine, Exalted, ...) is priced through the
        // exchange-overview "Currency" type for both games, same as everything else,
        // so categories are not excluded here even where currency-overview also exists.
        foreach (PriceCategories::exchange($game) as $type) {
            if ($data = $this->client->exchangeOverview($game, $league, $type)) {
                array_push($entries, ...$this->normalizeExchangeOverview($type, $data, $tradeNames));
            }
        }

        return $this->index($entries);
    }

    private function normalizeItemOverview(GameVersion $game, string $type, array $data): array
    {
        $core = $data['core'] ?? null;

        return array_map(function (array $line) use ($game, $type, $core) {
            [$chaos, $divine] = $game === GameVersion::Poe1
                ? [$line['chaosValue'] ?? null, $line['divineValue'] ?? null]
                : [
                    $core ? $this->convertToUnit($core, (float) ($line['primaryValue'] ?? 0), 'chaos') : null,
                    $core ? $this->convertToUnit($core, (float) ($line['primaryValue'] ?? 0), 'divine') : null,
                ];

            return [
                'name' => $line['name'] ?? null,
                'base_type' => $line['baseType'] ?? null,
                'category' => $type,
                'chaos_value' => $chaos,
                'divine_value' => $divine,
                'icon' => $this->normalizeIcon($line['icon'] ?? null),
                'listing_count' => $line['listingCount'] ?? $line['count'] ?? null,
                'corrupted' => $line['corrupted'] ?? null,
                'links' => $line['links'] ?? null,
                'gem_level' => $line['gemLevel'] ?? null,
                'gem_quality' => $line['gemQuality'] ?? null,
                'variant' => $line['variant'] ?? null,
            ];
        }, $data['lines'] ?? []);
    }

    private function normalizeCurrencyOverview(string $type, array $data): array
    {
        $details = collect($data['currencyDetails'] ?? [])->keyBy(
            fn ($d) => PriceCatalog::matchKey($d['name'] ?? null)
        );

        return array_map(function (array $line) use ($type, $details) {
            $name = $line['currencyTypeName'] ?? null;
            $detail = $details->get(PriceCatalog::matchKey($name));

            return [
                'name' => $name,
                'base_type' => null,
                'category' => $type,
                'chaos_value' => $line['chaosEquivalent'] ?? null,
                'divine_value' => null,
                'icon' => $this->normalizeIcon($detail['icon'] ?? null),
                'listing_count' => null,
                'corrupted' => null,
                'links' => null,
                'gem_level' => null,
                'gem_quality' => null,
                'variant' => null,
            ];
        }, $data['lines'] ?? []);
    }

    private function normalizeExchangeOverview(string $type, array $data, array $tradeNames = []): array
    {
        $core = $data['core'] ?? null;
        // core.items only ever carries metadata for the league's primary/secondary
        // reference currencies — everything else is just a bare id ("exalted", "alch")
        // and needs $tradeNames (or the static fallback) to get a real display name.
        $itemsMeta = collect($core['items'] ?? [])->keyBy('id')
            ->map(fn ($m) => ['name' => $m['name'] ?? null, 'icon' => $m['image'] ?? null]);

        return array_map(function (array $line) use ($type, $core, $itemsMeta, $tradeNames) {
            $id = $line['id'] ?? '';
            $meta = $itemsMeta->get($id) ?? ($tradeNames[$id] ?? null);
            $name = $meta['name'] ?? KnownCurrencyNames::lookup($id) ?? $this->slugToName($id);
            $primaryValue = (float) ($line['primaryValue'] ?? 0);

            return [
                'name' => $name,
                'base_type' => null,
                'category' => $type,
                'chaos_value' => $core ? $this->convertToUnit($core, $primaryValue, 'chaos') : null,
                'divine_value' => $core ? $this->convertToUnit($core, $primaryValue, 'divine') : null,
                'icon' => $this->normalizeIcon($meta['icon'] ?? null),
                'listing_count' => null,
                'corrupted' => null,
                'links' => null,
                'gem_level' => null,
                'gem_quality' => null,
                'variant' => null,
            ];
        }, $data['lines'] ?? []);
    }

    /** @return float|null value of 1 primaryValue-unit expressed in $targetId, or null if not derivable from this response. */
    private function convertToUnit(array $core, float $primaryValue, string $targetId): ?float
    {
        if (($core['primary'] ?? null) === $targetId) {
            return $primaryValue;
        }

        if (isset($core['rates'][$targetId])) {
            return $primaryValue * $core['rates'][$targetId];
        }

        return null;
    }

    private function slugToName(string $slug): string
    {
        return ucwords(str_replace('-', ' ', $slug));
    }

    private function normalizeIcon(?string $icon): ?string
    {
        if ($icon === null || $icon === '') {
            return null;
        }

        return str_starts_with($icon, '/') ? 'https://web.poecdn.com'.$icon : $icon;
    }

    private function index(array $entries): array
    {
        $byName = [];
        $byBaseType = [];

        foreach ($entries as $entry) {
            $nameKey = self::matchKey($entry['name'] ?? null);
            if ($nameKey !== '') {
                $byName[$nameKey][] = $entry;
            }

            // Only the dedicated "BaseType" category is safe to use as a fallback for
            // unmatched plain gear — a unique item's own base type must never leak in
            // here, or a rare belt would silently price itself as someone's unique belt.
            if ($entry['category'] === 'BaseType') {
                $baseKey = self::matchKey($entry['base_type'] ?? $entry['name'] ?? null);
                if ($baseKey !== '') {
                    $byBaseType[$baseKey][] = $entry;
                }
            }
        }

        return ['by_name' => $byName, 'by_base_type' => $byBaseType];
    }
}
