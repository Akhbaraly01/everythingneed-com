<?php

namespace Modules\Products\Services;

use Illuminate\Support\Facades\DB;
use Modules\Products\Entities\Product;

/**
 * G3: real trending — not a frontend shuffle.
 *
 * Trending score = weighted sum of:
 *   • product detail views (from analytics_events + recently_viewed) × 1
 *   • add-to-cart events (from analytics_events) × 3
 *   • completed orders (from order_items) × 5
 *
 * All counted over a rolling 7-day window so the list actually rotates
 * as interest shifts. The score is materialised on products.trending_score
 * by refreshScores() so the homepage can order by it without a subquery.
 *
 * Views are also denormalised to products.view_count (all-time) for the
 * "popular" sort and for admin reporting.
 */
class TrendingService
{
    private const VIEW_WEIGHT = 1;
    private const CART_WEIGHT = 3;
    private const ORDER_WEIGHT = 5;
    private const WINDOW_DAYS = 7;
    private const HOMEPAGE_LIMIT = 8;

    /**
     * Return the current trending product cards for the homepage.
     * Falls back to highest-rated if no engagement data exists yet.
     *
     * @return array<int, array{id: string, name: string, price: float, originalPrice: ?float, rating: ?float, image: ?string, category: ?string, link: string}>
     */
    public function homepageTrending(int $limit = self::HOMEPAGE_LIMIT): array
    {
        $products = Product::where('is_active', true)
            ->whereNotNull('approved_at')
            ->where(function ($q): void {
                $q->where('trending_score', '>', 0)
                  ->orWhereNotNull('rating');
            })
            ->orderByDesc('trending_score')
            ->orderByDesc('rating')
            ->orderByDesc('view_count')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        if ($products->isEmpty()) {
            return [];
        }

        return $products->map(fn (Product $p) => [
            'id'            => $p->id,
            'name'          => $p->name,
            'price'         => (float) $p->price,
            'originalPrice' => $p->compare_price !== null ? (float) $p->compare_price : null,
            'rating'        => $p->rating !== null ? (float) $p->rating : null,
            'image'         => $p->image_url ?? ($p->images[0] ?? null),
            'category'      => $p->category,
            'link'          => "/products/{$p->id}",
            'type'          => 'product',
        ])->all();
    }

    /**
     * Recompute trending_score and view_count for all active products.
     * Safe to run from a scheduler or Artisan command — does not block
     * the request path.
     */
    public function refreshScores(): int
    {
        $cutoff = now()->subDays(self::WINDOW_DAYS);

        // Aggregate views from both analytics_events and recently_viewed.
        $viewCounts = collect();

        // analytics_events: product_view events
        $analyticsViews = DB::table('analytics_events')
            ->select('entity_id', DB::raw('COUNT(*) as cnt'))
            ->where('event_type', 'product_view')
            ->where('entity_type', 'product')
            ->where('created_at', '>=', $cutoff)
            ->groupBy('entity_id')
            ->pluck('cnt', 'entity_id');

        foreach ($analyticsViews as $id => $cnt) {
            $viewCounts[$id] = ($viewCounts[$id] ?? 0) + (int) $cnt;
        }

        // recently_viewed: entries in the rolling window
        $recentViews = DB::table('recently_viewed')
            ->select('entity_id', DB::raw('COUNT(*) as cnt'))
            ->where('entity_type', 'product')
            ->where('viewed_at', '>=', $cutoff)
            ->groupBy('entity_id')
            ->pluck('cnt', 'entity_id');

        foreach ($recentViews as $id => $cnt) {
            $viewCounts[$id] = ($viewCounts[$id] ?? 0) + (int) $cnt;
        }

        // add-to-cart events × CART_WEIGHT
        $cartCounts = DB::table('analytics_events')
            ->select('entity_id', DB::raw('COUNT(*) as cnt'))
            ->where('event_type', 'add_to_cart')
            ->where('entity_type', 'product')
            ->where('created_at', '>=', $cutoff)
            ->groupBy('entity_id')
            ->pluck('cnt', 'entity_id');

        // completed orders × ORDER_WEIGHT
        $orderCounts = DB::table('order_items')
            ->select('product_id', DB::raw('SUM(quantity) as qty'))
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', ['completed', 'delivered'])
            ->where('orders.updated_at', '>=', $cutoff)
            ->groupBy('product_id')
            ->pluck('qty', 'product_id');

        // All-time view count (denormalised).
        $allTimeViews = DB::table('recently_viewed')
            ->select('entity_id', DB::raw('COUNT(*) as cnt'))
            ->where('entity_type', 'product')
            ->groupBy('entity_id')
            ->pluck('cnt', 'entity_id');

        $updated = 0;
        $products = Product::where('is_active', true)->get(['id']);

        foreach ($products as $product) {
            $views  = $viewCounts->get($product->id, 0);
            $carts  = $cartCounts->get($product->id, 0);
            $orders = (int) ($orderCounts->get($product->id, 0));

            $score = ($views * self::VIEW_WEIGHT)
                   + ($carts * self::CART_WEIGHT)
                   + ($orders * self::ORDER_WEIGHT);

            $allTime = (int) ($allTimeViews->get($product->id, 0));

            $product->forceFill([
                'trending_score' => $score,
                'view_count'     => $allTime,
            ])->saveQuietly();

            $updated++;
        }

        return $updated;
    }

    /**
     * Record a product view from the detail endpoint.
     * Writes to recently_viewed (per user or session) and fires an
     * analytics event. The denormalised view_count is refreshed by
     * refreshScores() on schedule — not on every request.
     */
    public function recordView(string $productId, ?string $userId, ?string $sessionId): void
    {
        $now = now();

        // Upsert recently_viewed: if the same product was viewed by the
        // same user/session in the last hour, just bump viewed_at.
        $query = DB::table('recently_viewed')
            ->where('entity_type', 'product')
            ->where('entity_id', $productId);

        if ($userId !== null) {
            $query->where('user_id', $userId);
        } else {
            $query->whereNull('user_id')->where('session_id', $sessionId);
        }

        $existing = $query->orderByDesc('viewed_at')->first();

        if ($existing && $now->diffInMinutes($existing->viewed_at) < 60) {
            $query->update(['viewed_at' => $now]);
        } else {
            try {
                DB::table('recently_viewed')->insert([
                    'id'          => \Illuminate\Support\Str::uuid(),
                    'user_id'     => $userId,
                    'session_id'  => $sessionId,
                    'entity_type' => 'product',
                    'entity_id'   => $productId,
                    'viewed_at'   => $now,
                ]);
            } catch (\Throwable) {
                // Duplicate or constraint — not critical for the request path.
            }
        }

        // Fire analytics event for the trending aggregator.
        try {
            DB::table('analytics_events')->insert([
                'id'          => \Illuminate\Support\Str::uuid(),
                'event_type'  => 'product_view',
                'entity_type' => 'product',
                'entity_id'   => $productId,
                'user_id'     => $userId,
                'session_id'  => $sessionId,
                'ip_address'  => request()?->ip(),
                'user_agent'  => mb_substr(request()?->userAgent() ?? '', 0, 500),
                'created_at'  => $now,
            ]);
        } catch (\Throwable) {
            // Analytics must never break a product page load.
        }

        // Bump the denormalised counter immediately so the number
        // moves even between scheduled refreshes.
        try {
            Product::where('id', $productId)->increment('view_count');
        } catch (\Throwable) {
            // Column may not exist in a partially-migrated state.
        }
    }

    /**
     * Return recently viewed product cards for a user (or guest session).
     *
     * @return array<int, array{id: string, name: string, price: float, originalPrice: ?float, image: ?string, category: ?string, link: string}>
     */
    public function recentViews(?string $userId, ?string $sessionId, int $limit = 10): array
    {
        if ($userId === null && $sessionId === null) {
            return [];
        }

        $query = DB::table('recently_viewed as rv')
            ->join('products', 'products.id', '=', 'rv.entity_id')
            ->where('rv.entity_type', 'product')
            ->where('products.is_active', true)
            ->whereNotNull('products.approved_at')
            ->orderByDesc('rv.viewed_at')
            ->limit($limit);

        if ($userId !== null) {
            $query->where('rv.user_id', $userId);
        } else {
            $query->whereNull('rv.user_id')->where('rv.session_id', $sessionId);
        }

        return $query->get([
            'products.id',
            'products.name',
            'products.price',
            'products.compare_price',
            'products.image_url',
            'products.images',
            'products.category',
            'rv.viewed_at',
        ])->map(fn ($row) => [
            'id'            => $row->id,
            'name'          => $row->name,
            'price'         => (float) $row->price,
            'originalPrice' => $row->compare_price !== null ? (float) $row->compare_price : null,
            'image'         => $row->image_url,
            'category'      => $row->category,
            'link'          => "/products/{$row->id}",
        ])->all();
    }
}
