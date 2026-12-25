<?php

namespace App\Services\Stash;

use RuntimeException;

/**
 * Parses a simple plain-text item list, one item per line:
 *   20x Chaos Orb
 *   Chaos Orb x20
 *   Headhunter            (quantity defaults to 1)
 *   # a comment / blank lines are ignored
 *
 * Meant for quick manual entry when the user doesn't have exported JSON.
 * Produces the same flat shape as GggItemNormalizer::normalize(), with
 * rarity/links/gem info left null since plain text carries none of that.
 *
 * @return array<int, array>
 */
class StashTextParser
{
    public static function parse(string $text): array
    {
        $items = [];

        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            [$name, $quantity] = self::parseLine($line);

            if ($name === '') {
                continue;
            }

            $items[] = [
                'name' => $name,
                'type_line' => $name,
                'base_type' => $name,
                'rarity' => null,
                'quantity' => $quantity,
                'links' => null,
                'gem_level' => null,
                'gem_quality' => null,
                'map_tier' => null,
                'corrupted' => false,
                'icon' => null,
            ];
        }

        if ($items === []) {
            throw new RuntimeException('貼上的文字裡找不到任何物品。');
        }

        return $items;
    }

    private static function parseLine(string $line): array
    {
        if (preg_match('/^(\d+)\s*[x×]\s*(.+)$/iu', $line, $m)) {
            return [trim($m[2]), (int) $m[1]];
        }

        if (preg_match('/^(.+?)\s*[x×]\s*(\d+)$/iu', $line, $m)) {
            return [trim($m[1]), (int) $m[2]];
        }

        return [$line, 1];
    }
}
