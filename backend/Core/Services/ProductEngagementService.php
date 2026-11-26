<?php

namespace Core\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Products\Entities\Product;

/**
 * Shared-kernel bridge for product engagement signals.
 *
 * The Products module owns product rows but must not reach directly into
 * Analytics (analytics_events), Engagement (recently_viewed) or Orders
 * (order_items/orders) tables. This service performs those cross-domain
 * reads/writes on the module's behalf, matching the documented Core
 * exemption in ModularMonolithTest.
 */
class ProductEngagementService
{
    /**
     * Aggregates used to recompute products.trending_score.
     *
     * @return array{views: array<string, int>, carts: array<string, int>, orders: array<string, int>, all_time: array<string, int>}
     */
    public function refreshMetrics(\DateTimeInterface $cutoff): array
    {
        $views = [];

        $analyticsViews = DB::table('analytics_events')
            ->select('entity_id', DB::raw('COUNT(*) as cnt'))
            ->where('event_type', 'product_view')
            ->where('entity_type', 'product')
            ->where('created_at', '>=', $cutoff)
            ->groupBy('entity_id')
            ->pluck('cnt', 'entity_id');

        foreach ($analyticsViews as $id => $cnt) {
            $views[$id] = ($views[$id] ?? 0) + (int) $cnt;
        }

        $recentViews = DB::table('recently_viewed')
            ->select('entity_id', DB::raw('COUNT(*) as cnt'))
            ->where('entity_type', 'product')
            ->where('viewed_at', '>=', $cutoff)
            ->groupBy('entity_id')
            ->pluck('cnt', 'entity_id');

        foreach ($recentViews as $id => $cnt) {
            $views[$id] = ($views[$id] ?? 0) + (int) $cnt;
        }

        $carts = DB::table('analytics_events')
            ->select('entity_id', DB::raw('COUNT(*) as cnt'))
            ->where('event_type', 'add_to_cart')
            ->where('entity_type', 'product')
            ->where('created_at', '>=', $cutoff)
            ->groupBy('entity_id')
            ->pluck('cnt', 'entity_id')
            ->all();

        $orders = DB::table('order_items')
            ->select('product_id', DB::raw('SUM(quantity) as qty'))
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', ['completed', 'delivered'])
            ->where('orders.updated_at', '>=', $cutoff)
            ->groupBy('product_id')
            ->pluck('qty', 'product_id')
            ->all();

        $allTime = DB::table('recently_viewed')
            ->select('entity_id', DB::raw('COUNT(*) as cnt'))
            ->where('entity_type', 'product')
            ->groupBy('entity_id')
            ->pluck('cnt', 'entity_id')
            ->all();

        return [
            'views' => $views,
            'carts' => $carts,
            'orders' => $orders,
            'all_time' => $allTime,
        ];
    }

    /**
     * Record a product detail view for a user or guest session.
     */
    public function recordView(string $productId, ?string $userId, ?string $sessionId): void
    {
        $now = now();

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
                    'id' => Str::uuid(),
                    'user_id' => $userId,
                    'session_id' => $sessionId,
                    'entity_type' => 'product',
                    'entity_id' => $productId,
                    'viewed_at' => $now,
                ]);
            } catch (\Throwable) {
                // Duplicate or constraint - not critical for the request path.
            }
        }

        try {
            DB::table('analytics_events')->insert([
                'id' => Str::uuid(),
                'event_type' => 'product_view',
                'entity_type' => 'product',
                'entity_id' => $productId,
                'user_id' => $userId,
                'session_id' => $sessionId,
                'ip_address' => request()?->ip(),
                'user_agent' => mb_substr(request()?->userAgent() ?? '', 0, 500),
                'created_at' => $now,
            ]);
        } catch (\Throwable) {
            // Analytics must never break a product page load.
        }

        try {
            Product::where('id', $productId)->increment('view_count');
        } catch (\Throwable) {
            // Column may not exist in a partially-migrated state.
        }
    }

    /**
     * Recently viewed product rows joined with their product payload.
     *
     * @return array<int, object>
     */
    public function recentViewRows(?string $userId, ?string $sessionId, int $limit): array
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
        ])->all();
    }
}
