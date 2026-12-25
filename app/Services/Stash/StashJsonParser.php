<?php

namespace App\Services\Stash;

use RuntimeException;

/**
 * Parses pasted JSON matching GGG's official stash shape — a single tab
 * ({"items": [...]}), a "stashes" list, or a bare array of tabs. This is
 * what the user gets by copying the response of their own authenticated
 * request to the stash endpoint (browser devtools, Postman, etc.) and is
 * also the shape the OAuth sync (once credentials exist) will produce, so
 * both paths share GggItemNormalizer.
 *
 * @return array<int, array> normalized items, see GggItemNormalizer::normalize()
 */
class StashJsonParser
{
    public static function parse(string $json): array
    {
        $decoded = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('JSON 格式錯誤：'.json_last_error_msg());
        }

        if (! is_array($decoded)) {
            throw new RuntimeException('貼上的內容不是有效的倉庫 JSON。');
        }

        $rawItems = GggItemNormalizer::flattenItems($decoded);

        if ($rawItems === []) {
            throw new RuntimeException('在貼上的 JSON 裡找不到任何物品（items）。');
        }

        return array_map(
            fn (array $item) => GggItemNormalizer::normalize($item),
            $rawItems
        );
    }
}
