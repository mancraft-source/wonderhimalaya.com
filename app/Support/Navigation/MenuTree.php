<?php

namespace App\Support\Navigation;

use Illuminate\Support\Str;

/**
 * Edits the nested item list stored on a Menu (add, update, move, duplicate, remove).
 * Every item is one node; where it sits decides how the header shows it:
 * menu → column heading → link, or menu → tab → column heading → link.
 *
 * @phpstan-type MenuItem array{id: string, type: string, ref: ?int, label: string, url: string, open_new_tab: bool, show_meta: bool, hidden: bool, children: array<int, array<string, mixed>>}
 */
final class MenuTree
{
    public const MAX_DEPTH = 4;

    /** Custom links may only be site paths, anchors, or web, email and phone links. */
    public const URL_PATTERN = '~^(?:/(?!/)|#|https?://|mailto:|tel:)\S*$~i';

    /** Ids are printed inside admin click handlers, so only plain ones are kept. */
    private const ID_PATTERN = '/^[a-z0-9]{1,32}$/D';

    /**
     * Gives every item an id and all keys, and trims levels the header cannot show.
     *
     * @param  array<int|string, mixed>|null  $items
     * @return array<int, array<string, mixed>>
     */
    public static function normalize(?array $items, int $depth = 1): array
    {
        if ($depth > self::MAX_DEPTH) {
            return [];
        }

        return array_values(array_map(fn (array $item): array => [
            'id' => is_string($item['id'] ?? null) && preg_match(self::ID_PATTERN, $item['id']) ? $item['id'] : self::newId(),
            'type' => array_key_exists($item['type'] ?? '', MenuResolver::TYPES) ? $item['type'] : 'url',
            'ref' => filled($item['ref'] ?? null) ? (int) $item['ref'] : null,
            'label' => trim((string) ($item['label'] ?? '')),
            'url' => trim((string) ($item['url'] ?? '')),
            'open_new_tab' => (bool) ($item['open_new_tab'] ?? false),
            'show_meta' => (bool) ($item['show_meta'] ?? true),
            'hidden' => (bool) ($item['hidden'] ?? false),
            'children' => self::normalize($item['children'] ?? [], $depth + 1),
        ], array_filter($items ?? [], is_array(...))));
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>|null
     */
    public static function find(array $items, string $id): ?array
    {
        foreach ($items as $item) {
            if ($item['id'] === $id) {
                return $item;
            }
            if ($found = self::find($item['children'], $id)) {
                return $found;
            }
        }

        return null;
    }

    /** Whether an item exists, is not on the last level, and is of a type that can hold others. */
    public static function canHoldItems(array $items, string $id): bool
    {
        $item = self::find($items, $id);

        return $item !== null && $item['type'] !== 'latest_posts' && self::depthOf($items, $id) < self::MAX_DEPTH;
    }

    /** Level of an item (1 = top of the menu), or 0 when it does not exist. */
    public static function depthOf(array $items, string $id): int
    {
        foreach ($items as $item) {
            if ($item['id'] === $id) {
                return 1;
            }
            if ($depth = self::depthOf($item['children'], $id)) {
                return $depth + 1;
            }
        }

        return 0;
    }

    /** Number of levels an item takes up, itself included. */
    public static function heightOf(array $item): int
    {
        return 1 + max([0, ...array_map(self::heightOf(...), $item['children'])]);
    }

    public static function count(array $items): int
    {
        return array_sum(array_map(fn (array $item): int => 1 + self::count($item['children'] ?? []), $items));
    }

    /** @param  array<string, mixed>  $changes */
    public static function update(array $items, string $id, array $changes): array
    {
        return array_map(fn (array $item): array => $item['id'] === $id
            ? array_merge($item, $changes)
            : ['children' => self::update($item['children'], $id, $changes)] + $item, $items);
    }

    public static function remove(array $items, string $id): array
    {
        return array_values(array_map(
            fn (array $item): array => ['children' => self::remove($item['children'], $id)] + $item,
            array_filter($items, fn (array $item): bool => $item['id'] !== $id),
        ));
    }

    /** Inserts an item under a parent (null = top level), at the end unless an index is given. */
    public static function insert(array $items, array $new, ?string $parentId = null, ?int $index = null): array
    {
        if ($parentId === null) {
            array_splice($items, max(0, $index ?? count($items)), 0, [$new]);

            return $items;
        }

        return array_map(fn (array $item): array => [
            'children' => $item['id'] === $parentId
                ? self::insert($item['children'], $new, null, $index)
                : self::insert($item['children'], $new, $parentId, $index),
        ] + $item, $items);
    }

    /** Moves an item with everything under it. Returns null when the target cannot hold it or it would sit too deep. */
    public static function move(array $items, string $id, ?string $parentId, int $index): ?array
    {
        $item = self::find($items, $id);

        if (! $item || ($parentId !== null && ($parentId === $id || self::find($item['children'], $parentId)))) {
            return null;
        }

        $parentDepth = $parentId === null ? 0 : self::depthOf($items, $parentId);

        if (($parentId !== null && ! self::canHoldItems($items, $parentId)) || $parentDepth + self::heightOf($item) > self::MAX_DEPTH) {
            return null;
        }

        return self::insert(self::remove($items, $id), $item, $parentId, $index);
    }

    /** Copies an item and everything under it, right below the original. */
    public static function duplicate(array $items, string $id): array
    {
        $result = [];

        foreach ($items as $item) {
            $result[] = ['children' => self::duplicate($item['children'], $id)] + $item;

            if ($item['id'] === $id) {
                $result[] = self::withNewIds($item);
            }
        }

        return $result;
    }

    private static function withNewIds(array $item): array
    {
        return ['id' => self::newId(), 'children' => array_map(self::withNewIds(...), $item['children'])] + $item;
    }

    private static function newId(): string
    {
        return Str::lower(Str::random(10));
    }
}
