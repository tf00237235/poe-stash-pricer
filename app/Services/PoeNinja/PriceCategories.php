<?php

namespace App\Services\PoeNinja;

use App\Enums\GameVersion;

/**
 * The `type` query values poe.ninja's economy endpoints accept, per
 * https://poe.ninja/docs/api. Used to build a full price catalog for a
 * league since there is no "fetch everything" endpoint.
 */
class PriceCategories
{
    /** Currency-exchange categories (exchange/current/overview). Same response shape for both games. */
    public static function exchange(GameVersion $game): array
    {
        return match ($game) {
            GameVersion::Poe1 => [
                'Currency', 'Fragment', 'Runegraft', 'AllflameEmber', 'Tattoo', 'Omen',
                'DjinnCoin', 'Ducat', 'EnshroudingCrystal', 'DivinationCard', 'Artifact',
                'Oil', 'DeliriumOrb', 'Scarab', 'Astrolabe', 'Thread', 'Fossil', 'Resonator',
                'Essence',
            ],
            GameVersion::Poe2 => [
                'Currency', 'Fragments', 'Abyss', 'UncutGems', 'LineageSupportGems',
                'Essences', 'SoulCores', 'Idols', 'Runes', 'Ritual', 'Expedition',
                'Delirium', 'Breach', 'Verisium', 'Forgemarks',
            ],
        };
    }

    /** Stash item-overview categories (stash/current/item/overview). */
    public static function items(GameVersion $game): array
    {
        return match ($game) {
            GameVersion::Poe1 => [
                'Wombgift', 'Corpse', 'Viscera', 'Incubator', 'UniqueWeapon', 'UniqueArmour',
                'UniqueAccessory', 'UniqueFlask', 'UniqueJewel', 'ForbiddenJewel', 'ShrineBelt',
                'UniqueTincture', 'UniqueRelic', 'SkillGem', 'ImbuedGem', 'ClusterJewel', 'Map',
                'BlightedMap', 'BlightRavagedMap', 'UniqueMap', 'ValdoMap', 'Invitation',
                'Memory', 'IncursionTemple', 'ScryingOrb', 'BaseType', 'Flask', 'Beast', 'Vial',
            ],
            GameVersion::Poe2 => [
                'UniqueWeapons', 'UniqueArmours', 'UniqueAccessories', 'UniqueFlasks',
                'UniqueCharms', 'UniqueJewels', 'UniqueSanctumRelics', 'UniqueTablets',
                'PrecursorTablets',
            ],
        };
    }

    /** Stash currency-overview categories (stash/current/currency/overview). PoE 1 only. */
    public static function currency(GameVersion $game): array
    {
        return match ($game) {
            GameVersion::Poe1 => ['Currency', 'Fragment'],
            GameVersion::Poe2 => [],
        };
    }
}
