<?php
/**
 * iCareDonate — Category Lookup & Resolution Helpers
 * includes/categories.php
 *
 * Resolves numeric category IDs, slugs, and names against the authoritative
 * `categories` table so UI responses always expose human-readable labels.
 */

declare(strict_types=1);

/**
 * Loads categories keyed by id, lowercase slug, and lowercase name.
 *
 * @return array{by_id: array<string, array{id:int, name:string, slug:string}>, by_key: array<string, array{id:int, name:string, slug:string}>}
 */
function icd_load_category_lookup(PDO $pdo): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $byId = [];
    $byKey = [];

    try {
        $stmt = $pdo->query('SELECT id, name, slug FROM categories ORDER BY sort_order ASC, id ASC');
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $id = (int)($row['id'] ?? 0);
                $name = trim((string)($row['name'] ?? ''));
                $slug = trim((string)($row['slug'] ?? ''));
                if ($id <= 0 || $name === '') {
                    continue;
                }
                $entry = ['id' => $id, 'name' => $name, 'slug' => $slug !== '' ? $slug : (string)$id];
                $byId[(string)$id] = $entry;
                $byKey[strtolower($entry['slug'])] = $entry;
                $byKey[strtolower($name)] = $entry;
            }
        }
    } catch (Throwable $e) {
        // Fallback below if categories table is unavailable
    }

    if (empty($byId)) {
        $defaults = [
            ['id' => 1, 'name' => 'Food & Groceries',          'slug' => 'food-groceries'],
            ['id' => 2, 'name' => 'School Supplies',           'slug' => 'school-supplies'],
            ['id' => 3, 'name' => 'Clothing & Shoes',          'slug' => 'clothing-shoes'],
            ['id' => 4, 'name' => 'Medical & First Aid',       'slug' => 'medical-first-aid'],
            ['id' => 5, 'name' => 'Household Essentials',      'slug' => 'household-goods'],
            ['id' => 6, 'name' => 'Books & Educational',       'slug' => 'books-educational'],
            ['id' => 7, 'name' => 'Toys & Children',           'slug' => 'toys-games'],
            ['id' => 8, 'name' => 'Electronics & Devices',     'slug' => 'electronics-gadgets'],
            ['id' => 9, 'name' => 'Emergency Disaster Relief', 'slug' => 'other-essentials'],
        ];
        foreach ($defaults as $entry) {
            $byId[(string)$entry['id']] = $entry;
            $byKey[strtolower($entry['slug'])] = $entry;
            $byKey[strtolower($entry['name'])] = $entry;
        }
    }

    // Legacy slug aliases -> canonical category entry
    $aliases = [
        'medical-hygiene'      => 'medical-first-aid',
        'household-essentials' => 'household-goods',
        'electronics-devices'  => 'electronics-gadgets',
    ];
    foreach ($aliases as $alias => $targetSlug) {
        if (isset($byKey[$targetSlug]) && !isset($byKey[$alias])) {
            $byKey[$alias] = $byKey[$targetSlug];
        }
    }

    $cache = ['by_id' => $byId, 'by_key' => $byKey];
    return $cache;
}

/**
 * Resolves a raw category value (ID, slug, or name) and optional category_id.
 *
 * @return array{id: ?int, slug: string, name: string}
 */
function icd_resolve_category(PDO $pdo, mixed $rawCategory, mixed $rawCategoryId = null): array
{
    $lookup = icd_load_category_lookup($pdo);

    $catIdStr = is_scalar($rawCategoryId) ? trim((string)$rawCategoryId) : '';
    if ($catIdStr !== '' && ctype_digit($catIdStr) && isset($lookup['by_id'][$catIdStr])) {
        return $lookup['by_id'][$catIdStr];
    }

    $rawStr = is_scalar($rawCategory) ? trim((string)$rawCategory) : '';
    if ($rawStr !== '') {
        if (ctype_digit($rawStr) && isset($lookup['by_id'][$rawStr])) {
            return $lookup['by_id'][$rawStr];
        }
        $lower = strtolower($rawStr);
        if (isset($lookup['by_key'][$lower])) {
            return $lookup['by_key'][$lower];
        }
        return [
            'id'   => ($catIdStr !== '' && ctype_digit($catIdStr)) ? (int)$catIdStr : null,
            'slug' => $rawStr,
            'name' => $rawStr,
        ];
    }

    return [
        'id'   => null,
        'slug' => 'other-essentials',
        'name' => 'General',
    ];
}
