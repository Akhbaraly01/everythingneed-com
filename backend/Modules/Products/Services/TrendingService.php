<?php

namespace Modules\Products\Services;

use Core\Services\ProductEngagementService;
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
    public function __construct(private ProductEngagementService $engagement) {}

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

        $metrics = $this->engagement->refreshMetrics($cutoff);
        $viewCounts = collect($metrics['views']);

        $cartCounts = collect($metrics['carts']);
        $orderCounts = collect($metrics['orders']);
        $allTimeViews = collect($metrics['all_time']);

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
        $this->engagement->recordView($productId, $userId, $sessionId);
    }

    /**
     * Return recently viewed product cards for a user (or guest session).
     *
     * @return array<int, array{id: string, name: string, price: float, originalPrice: ?float, image: ?string, category: ?string, link: string}>
     */
    public function recentViews(?string $userId, ?string $sessionId, int $limit = 10): array
    {
        return collect($this->engagement->recentViewRows($userId, $sessionId, $limit))
            ->map(fn ($row) => [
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
