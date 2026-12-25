<?php

namespace App\Services\PoeNinja;

/**
 * Fallback for exchange-overview line ids (e.g. "alch", "exalted") that poe.ninja
 * doesn't resolve to a display name anywhere in the response. PoE1 gets real names
 * from the currency-overview endpoint's currencyDetails[].tradeId (see PriceCatalog);
 * PoE2 has no such endpoint, so common orbs shared between both games are hardcoded
 * here from the long-stable official trade-site currency codes. Anything missing
 * falls back further to a slugified guess (PriceCatalog::slugToName).
 */
class KnownCurrencyNames
{
    private const MAP = [
        'chaos' => 'Chaos Orb',
        'divine' => 'Divine Orb',
        'exalted' => 'Exalted Orb',
        'alch' => 'Orb of Alchemy',
        'alt' => 'Orb of Alteration',
        'aug' => 'Orb of Augmentation',
        'annul' => 'Orb of Annulment',
        'chance' => 'Orb of Chance',
        'regret' => 'Orb of Regret',
        'scour' => 'Orb of Scouring',
        'regal' => 'Regal Orb',
        'vaal' => 'Vaal Orb',
        'chrome' => 'Chromatic Orb',
        'jewellers' => "Jeweller's Orb",
        'fusing' => 'Orb of Fusing',
        'chisel' => "Cartographer's Chisel",
        'blessed' => 'Blessed Orb',
        'gcp' => "Gemcutter's Prism",
        'wisdom' => 'Scroll of Wisdom',
        'portal' => 'Portal Scroll',
        'transmute' => 'Orb of Transmutation',
        'armourers-scrap' => "Armourer's Scrap",
        'blacksmiths-whetstone' => "Blacksmith's Whetstone",
        'bauble' => "Glassblower's Bauble",
    ];

    public static function lookup(string $tradeId): ?string
    {
        return self::MAP[$tradeId] ?? null;
    }
}
