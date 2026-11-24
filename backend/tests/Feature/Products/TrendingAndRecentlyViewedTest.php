<?php

namespace Tests\Feature\Products;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Products\Entities\Product;
use Modules\Products\Services\TrendingService;
use Modules\Vendors\Entities\Vendor;
use Tests\TestCase;

/**
 * Phase 16 post-START Phase 6 regression: G2 (server-backed Recently
 * Viewed) and G3 (real Trending).
 *
 * G2: product detail views are recorded server-side (recently_viewed +
 * analytics_events), the POST /api/products/{id}/view endpoint works for
 * both authed and anonymous users, and the homepage supplies a server
 * trail to authed users.
 *
 * G3: trending_score is computed from real engagement signals (views,
 * cart adds, completed orders) over a rolling 7-day window. The homepage
 * consumes server-computed trending, not a client-side shuffle.
 */
class TrendingAndRecentlyViewedTest extends TestCase
{
    private function liveProduct(array $attributes = []): Product
    {
        $vendorUser = $this->createVendorUser();
        $vendor = $this->createVendor($vendorUser);

        return Product::factory()->create(array_merge([
            'vendor_id' => $vendor->id,
            'is_active' => true,
            'approved_at' => now(),
        ], $attributes));
    }

    // ── G2: server-backed recently viewed ──────────────────────────

    public function test_product_view_endpoint_records_for_authed_user(): void
    {
        $product = $this->liveProduct(['name' => 'View Tracked']);
        $user = $this->createUser();
        $this->actingAs($user, 'sanctum');

        $this->postJson("/api/products/{$product->id}/view")->assertStatus(204);

        $this->assertSame(
            1,
            DB::table('recently_viewed')
                ->where('entity_type', 'product')
                ->where('entity_id', $product->id)
                ->where('user_id', $user->id)
                ->count(),
            'recently_viewed should have one row for this user+product',
        );

        $this->assertSame(
            1,
            DB::table('analytics_events')
                ->where('event_type', 'product_view')
                ->where('entity_id', $product->id)
                ->count(),
            'analytics_events should have a product_view row',
        );

        // view_count on the product should be incremented.
        $this->assertGreaterThan(0, (int) $product->fresh()->view_count);
    }

    public function test_product_view_endpoint_records_for_guest(): void
    {
        $product = $this->liveProduct(['name' => 'Guest View']);

        $this->postJson("/api/products/{$product->id}/view")->assertStatus(204);

        $this->assertSame(
            1,
            DB::table('recently_viewed')
                ->whereNull('user_id')
                ->where('entity_id', $product->id)
                ->count(),
            'recently_viewed should have one row for the guest session',
        );
    }

    public function test_product_view_endpoint_does_not_record_hidden_products(): void
    {
        $vendorUser = $this->createVendorUser();
        $vendor = $this->createVendor($vendorUser);
        $hidden = Product::factory()->create([
            'vendor_id' => $vendor->id,
            'is_active' => false,
            'approved_at' => null,
        ]);

        $this->postJson("/api/products/{$hidden->id}/view")->assertStatus(204);

        $this->assertSame(
            0,
            DB::table('recently_viewed')->where('entity_id', $hidden->id)->count(),
            'Hidden products must not be tracked',
        );
    }

    public function test_recent_views_returns_products_for_authed_user(): void
    {
        $product = $this->liveProduct(['name' => 'Recent Trail']);
        $user = $this->createUser();
        $this->actingAs($user, 'sanctum');

        $this->postJson("/api/products/{$product->id}/view");

        $trail = app(TrendingService::class)->recentViews($user->id, null, 10);

        $this->assertCount(1, $trail);
        $this->assertSame($product->id, $trail[0]['id']);
    }

    public function test_homepage_includes_recently_viewed_for_authed_users(): void
    {
        $product = $this->liveProduct(['name' => 'Homepage Recent']);
        $user = $this->createUser();
        $this->actingAs($user, 'sanctum');

        $this->postJson("/api/products/{$product->id}/view");

        Cache::flush();

        $response = $this->get('/');

        $recentlyViewed = $response->inertiaProps('recentlyViewed');
        $this->assertIsArray($recentlyViewed);
        $this->assertCount(1, $recentlyViewed);
        $this->assertSame($product->id, $recentlyViewed[0]['id']);
    }

    public function test_homepage_recently_viewed_empty_for_guests(): void
    {
        $response = $this->get('/');

        $this->assertSame([], $response->inertiaProps('recentlyViewed'));
    }

    // ── G3: real trending ─────────────────────────────────────────

    public function test_trending_service_returns_products_ordered_by_score(): void
    {
        $lowScore = $this->liveProduct(['name' => 'Low Trending']);
        $highScore = $this->liveProduct(['name' => 'High Trending']);

        // Give highScore more views.
        $svc = app(TrendingService::class);
        $svc->recordView($highScore->id, $this->createUser()->id, null);
        $svc->recordView($highScore->id, $this->createUser()->id, null);
        $svc->recordView($lowScore->id, $this->createUser()->id, null);

        $svc->refreshScores();

        $this->assertGreaterThan(
            (float) $lowScore->fresh()->trending_score,
            (float) $highScore->fresh()->trending_score,
            'High-view product should have a higher trending_score',
        );

        $trending = $svc->homepageTrending(8);
        $this->assertNotEmpty($trending, 'Trending list should not be empty');

        // The first item should be the high-score product.
        $this->assertSame($highScore->id, $trending[0]['id']);
    }

    public function test_homepage_includes_server_trending(): void
    {
        $product = $this->liveProduct(['name' => 'Trending on Home']);
        $svc = app(TrendingService::class);
        $svc->recordView($product->id, $this->createUser()->id, null);
        $svc->refreshScores();

        Cache::flush();

        $response = $this->get('/');

        $trending = $response->inertiaProps('trending');
        $this->assertIsArray($trending);
        $this->assertNotEmpty($trending, 'Homepage should include server-computed trending');

        $ids = array_column($trending, 'id');
        $this->assertContains($product->id, $ids);
    }

    public function test_trending_falls_back_to_rating_when_no_engagement(): void
    {
        // Fresh DB with no views — trending should still return products
        // ordered by rating as a fallback.
        $highRated = $this->liveProduct(['name' => 'High Rated', 'rating' => 4.8]);
        $lowRated = $this->liveProduct(['name' => 'Low Rated', 'rating' => 2.0]);

        Cache::flush();

        $svc = app(TrendingService::class);
        $trending = $svc->homepageTrending(8);

        $this->assertNotEmpty($trending);

        $ids = array_column($trending, 'id');
        $highIdx = array_search($highRated->id, $ids);
        $lowIdx = array_search($lowRated->id, $ids);

        $this->assertNotFalse($highIdx);
        $this->assertNotFalse($lowIdx);
        $this->assertLessThan($lowIdx, $highIdx, 'Higher-rated product should rank first');
    }

    public function test_trending_sort_is_available_on_product_listing(): void
    {
        $this->liveProduct(['name' => 'Trending Sort Test']);

        $response = $this->getJson('/api/products?sort=trending&per_page=5');

        $response->assertOk();
        $response->assertJsonStructure(['data', 'meta', 'facets']);
    }

    public function test_view_count_increments_on_each_view(): void
    {
        $product = $this->liveProduct(['name' => 'Counter Test']);
        $initial = (int) $product->fresh()->view_count;

        $svc = app(TrendingService::class);
        $svc->recordView($product->id, $this->createUser()->id, null);
        $svc->recordView($product->id, $this->createUser()->id, null);

        $this->assertSame($initial + 2, (int) $product->fresh()->view_count);
    }

    public function test_duplicate_views_within_an_hour_upsert_not_insert(): void
    {
        $product = $this->liveProduct();
        $user = $this->createUser();

        $svc = app(TrendingService::class);
        $svc->recordView($product->id, $user->id, null);
        $svc->recordView($product->id, $user->id, null);

        $this->assertSame(
            1,
            DB::table('recently_viewed')
                ->where('user_id', $user->id)
                ->where('entity_id', $product->id)
                ->count(),
            'Two views within an hour should upsert, not insert a duplicate',
        );
    }

    public function test_trending_service_refresh_updates_all_products(): void
    {
        $productA = $this->liveProduct();
        $productB = $this->liveProduct();

        $svc = app(TrendingService::class);
        $svc->recordView($productA->id, $this->createUser()->id, null);

        $updated = $svc->refreshScores();

        $this->assertGreaterThan(0, $updated, 'refreshScores should update at least one product');
        $this->assertGreaterThan(
            (float) $productB->fresh()->trending_score,
            (float) $productA->fresh()->trending_score,
            'Product with views should have a higher score',
        );
    }
}
