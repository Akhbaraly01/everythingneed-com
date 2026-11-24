<?php

namespace Modules\Products\Support;

use Illuminate\Http\Request;

/**
 * Phase 16 / G1: one normaliser for every product-discovery filter.
 *
 * Both the public JSON API (/api/products) and the Inertia catalogue page
 * (/products) call fromRequest() so a filter means exactly the same thing on
 * both surfaces. Everything is clamped/whitelisted here, never trusted from
 * the query string: no raw value ever reaches a column name, an ORDER BY or
 * an unbound SQL fragment.
 */
final class ProductDiscoveryFilters
{
    public const CONDITION_NEW = 'new';
    public const CONDITION_USED = 'used';
    public const CONDITION_REFURBISHED = 'refurbished';
    public const CONDITION_FOR_PARTS = 'for_parts';

    /** @var list<string> */
    public const CONDITIONS = [
        self::CONDITION_NEW,
        self::CONDITION_USED,
        self::CONDITION_REFURBISHED,
        self::CONDITION_FOR_PARTS,
    ];

    /** @var array<string, string> */
    public const CONDITION_LABELS = [
        self::CONDITION_NEW => 'New',
        self::CONDITION_USED => 'Used',
        self::CONDITION_REFURBISHED => 'Refurbished',
        self::CONDITION_FOR_PARTS => 'For parts',
    ];

    private const MAX_PRICE = 100_000_000;

    /**
     * @return array{
     *   min_price?: float, max_price?: float, condition?: list<string>,
     *   in_stock?: bool, min_rating?: float, subcategory?: string
     * }
     */
    public static function fromRequest(Request $request): array
    {
        $filters = [];

        $min = self::price($request->query('min_price'));
        $max = self::price($request->query('max_price'));

        // A reversed range is a common mistake (swapping the two boxes);
        // normalise it rather than returning a mysteriously empty page.
        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        if ($min !== null) {
            $filters['min_price'] = $min;
        }
        if ($max !== null) {
            $filters['max_price'] = $max;
        }

        $conditions = self::conditions($request->query('condition'));
        if ($conditions !== []) {
            $filters['condition'] = $conditions;
        }

        if (filter_var($request->query('in_stock', false), FILTER_VALIDATE_BOOLEAN)) {
            $filters['in_stock'] = true;
        }

        $rating = $request->query('min_rating');
        if (is_numeric($rating)) {
            $filters['min_rating'] = max(0.0, min(5.0, (float) $rating));
        }

        $subcategory = trim((string) $request->query('subcategory', ''));
        if ($subcategory !== '' && strlen($subcategory) <= 100) {
            $filters['subcategory'] = $subcategory;
        }

        return $filters;
    }

    /** @param mixed $value */
    private static function price($value): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        $price = (float) $value;

        return $price >= 0 && $price <= self::MAX_PRICE ? $price : null;
    }

    /**
     * Accepts `condition=used`, `condition=used,new` or repeated/array
     * query parameters. Unknown tokens are dropped; an all-invalid value is
     * treated as "no filter", not as "match nothing".
     *
     * @param  mixed  $value
     * @return list<string>
     */
    private static function conditions($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $tokens = is_array($value) ? $value : explode(',', (string) $value);
        $valid = [];

        foreach ($tokens as $token) {
            $token = strtolower(trim((string) $token));
            if (in_array($token, self::CONDITIONS, true) && ! in_array($token, $valid, true)) {
                $valid[] = $token;
            }
        }

        return $valid;
    }
}
