<?php

namespace Tests\Feature\Products;

use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\Products\Entities\Product;
use Modules\Vendors\Entities\Vendor;
use Tests\TestCase;

class HomeFeedTest extends TestCase
{
    use RefreshDatabase;

    private Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        Cache::forget('rbac.matrix');
        Cache::forget('home_products_per_batch');

        $this->vendor = Vendor::factory()->create();
        Product::factory()->count(20)->create(['vendor_id' => $this->vendor->id]);
    }

    public function test_guest_feed_returns_card_shape_with_meta(): void
    {
        $res = $this->getJson('/api/home/feed')->assertOk();

        $card = $res->json('data.0');
        foreach (['id', 'name', 'price', 'image', 'category', 'type', 'link'] as $key) {
            $this->assertArrayHasKey($key, $card);
        }
        $this->assertSame('product', $card['type']);
        // The live contract is HomePageController@feed: default 48 (the
        // Super Admin setting fallback), clamped to 4..100. All 20 real rows
        // fit on the first page, so `data` is 20 while `per_page` stays 48.
        $this->assertCount(20, $res->json('data'));
        $this->assertSame(1, $res->json('meta.current_page'));
        $this->assertSame(48, $res->json('meta.per_page'));
        $this->assertSame(20, $res->json('meta.total'));
    }

    public function test_feed_uses_setting_page_size_and_clamps_to_four_to_one_hundred(): void
    {
        DB::table('system_settings')->where('key', 'home.products_per_batch')->delete();
        DB::table('system_settings')->insert([
            'id' => (string) Str::uuid(),
            'key' => 'home.products_per_batch',
            'value' => '6',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Cache::forget('home_products_per_batch');

        $res = $this->getJson('/api/home/feed')->assertOk();
        $this->assertCount(6, $res->json('data'));
        $this->assertSame(6, $res->json('meta.per_page'));

        $this->assertSame(4, $this->getJson('/api/home/feed?per_page=1')->json('meta.per_page'));
        $this->assertSame(100, $this->getJson('/api/home/feed?per_page=999')->json('meta.per_page'));
        $this->assertCount(20, $this->getJson('/api/home/feed?per_page=999')->json('data'));
    }

    public function test_feed_covers_every_product_exactly_once_across_pages(): void
    {
        $collected = [];
        foreach ([1, 2, 3, 4] as $page) {
            $res = $this->getJson("/api/home/feed?per_page=6&page={$page}")->assertOk();
            $this->assertSame($page, $res->json('meta.current_page'));
            $collected = array_merge($collected, collect($res->json('data'))->pluck('id')->all());
        }

        $expected = Product::where('is_active', true)
            ->whereNotNull('approved_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->pluck('id')
            ->all();

        $this->assertSame($expected, $collected);
        $this->assertCount(20, $collected);
        $this->assertCount(20, array_unique($collected));
    }

    public function test_feed_breaks_identical_created_at_ties_with_descending_id(): void
    {
        Product::query()->delete();

        $stamp = '2026-01-01 00:00:00';
        $ids = [
            '00000000-0000-4000-8000-000000000001',
            '00000000-0000-4000-8000-000000000003',
            '00000000-0000-4000-8000-000000000005',
            '00000000-0000-4000-8000-000000000002',
            '00000000-0000-4000-8000-000000000004',
        ];
        foreach ($ids as $id) {
            Product::factory()->create([
                'id' => $id,
                'vendor_id' => $this->vendor->id,
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ]);
        }

        $expected = $ids;
        rsort($expected);

        $collected = [];
        foreach ([1, 2, 3] as $page) {
            $res = $this->getJson("/api/home/feed?per_page=2&page={$page}")->assertOk();
            $collected = array_merge($collected, collect($res->json('data'))->pluck('id')->all());
        }

        $this->assertSame($expected, $collected);
        $this->assertSame(5, $res->json('meta.total'));
    }

    public function test_home_feed_route_is_registered_once_with_the_live_controller(): void
    {
        $matches = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => in_array('GET', $route->methods(), true) && $route->uri() === 'api/home/feed')
            ->values();

        $this->assertCount(1, $matches);
        $this->assertSame('App\Http\Controllers\Web\HomePageController@feed', $matches->first()->getActionName());

        // Laravel's route collection de-duplicates identical GET URIs, so the
        // count above cannot detect a second registration by itself. Guard
        // the removed module declaration against being reintroduced.
        $this->assertStringNotContainsString(
            "'/home/feed'",
            (string) file_get_contents(base_path('Modules/Products/Routes/api.php')),
        );
    }
}
