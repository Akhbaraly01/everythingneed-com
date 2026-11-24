<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\HomeMerchandisingSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Admin\Entities\HomeQuickLink;
use Modules\Needs\Entities\NeedCategory;
use Modules\Needs\Entities\NeedItem;
use Modules\Products\Entities\Product;
use Modules\Vendors\Entities\Vendor;
use Tests\TestCase;

/**
 * Phase 16 / Phase 3 regression coverage.
 *
 * Pins the behaviour of the homepage merchandising layer that used to be
 * hardcoded in TypeScript / did not exist at all:
 *   G4  - banners are fully CMS-owned (schedule, status, position, alt text)
 *   G5  - products.featured drives the homepage rail and the public API
 *   G8  - the icon row is admin-owned data with safe, validated values
 *   G9  - flash sales are genuine server-side time-limited windows
 *   G17 - side banners come from CMS slots, not compiled constants
 */
class HomeMerchandisingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        Cache::forget('rbac.matrix');
        // The homepage caches its batch size for five minutes; a value left
        // over from a previous test must not leak into these assertions.
        Cache::forget('home_products_per_batch');
    }

    // ── Fixtures ───────────────────────────────────────────────────────────

    private function superAdmin(): User
    {
        return $this->actingAsUser('super_admin');
    }

    /** @param array<string, mixed> $overrides */
    private function quickLink(array $overrides = []): HomeQuickLink
    {
        return HomeQuickLink::create(array_merge([
            'id' => (string) Str::uuid(),
            'slug' => 'link-'.Str::random(8),
            'title' => 'Learn',
            'icon' => 'GraduationCap',
            'gradient' => 'from-emerald-500 to-teal-600',
            'href' => '/learn',
            'sort_order' => 0,
            'is_active' => true,
        ], $overrides));
    }

    /** @param array<string, mixed> $overrides */
    private function banner(array $overrides = [])
    {
        $id = (string) Str::uuid();

        DB::table('cms_banners')->insert(array_merge([
            'id' => $id,
            'title' => 'Hero campaign',
            'subtitle' => 'Real CMS subtitle',
            'cta_label' => 'Shop now',
            'image_url' => null,
            'mobile_image_url' => null,
            'alt_text' => 'Descriptive campaign image alt text',
            'link_url' => '/products',
            'position' => 'homepage',
            'gradient' => 'from-blue-500 to-blue-600',
            'icon' => 'zap',
            'is_active' => true,
            'sort_order' => 0,
            'status' => 'published',
            'starts_at' => null,
            'ends_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));

        return DB::table('cms_banners')->where('id', $id)->first();
    }

    /** @param array<string, mixed> $overrides */
    private function deal(array $overrides = []): NeedItem
    {
        return NeedItem::create(array_merge([
            'category_id' => NeedCategory::create([
                'name' => 'Deals '.uniqid(),
                'slug' => 'deals-'.uniqid(),
                'description' => 'Merchandising test category',
                'icon' => 'tag',
                'color' => '#10B981',
            ])->id,
            'user_id' => User::factory()->create()->id,
            'name' => 'Deal '.uniqid(),
            'description' => 'A real published deal',
            'price' => 100,
            'status' => NeedItem::STATUS_PUBLISHED,
            'is_available' => true,
        ], $overrides));
    }

    /** @param array<string, mixed> $overrides */
    private function product(array $overrides = []): Product
    {
        $vendor = Vendor::factory()->create();

        return Product::factory()->create(array_merge(
            ['vendor_id' => $vendor->id],
            $overrides,
        ));
    }

    // ── G8: admin-owned quick links ────────────────────────────────────────

    public function test_guests_and_plain_users_cannot_manage_home_merchandising(): void
    {
        $deal = $this->deal();

        $this->getJson('/api/admin/home/quick-links')->assertUnauthorized();
        $this->getJson('/api/admin/flash-sales')->assertUnauthorized();

        $this->actingAsUser('user');
        $this->postJson('/api/admin/home/quick-links', [
            'slug' => 'nope', 'title' => 'Nope', 'href' => '/learn',
        ])->assertForbidden();
        $this->postJson("/api/admin/flash-sales/{$deal->id}/schedule", [
            'flash_price' => 80, 'ends_at' => now()->addDay()->toDateTimeString(),
        ])->assertForbidden();
    }

    public function test_super_admin_can_create_update_reorder_and_delete_quick_links(): void
    {
        $this->superAdmin();

        $created = $this->postJson('/api/admin/home/quick-links', [
            'slug' => 'learn',
            'title' => 'Learn',
            'icon' => 'GraduationCap',
            'gradient' => 'from-emerald-500 to-teal-600',
            'href' => '/learn',
            'sort_order' => 5,
        ])->assertStatus(201)->assertJsonPath('data.slug', 'learn');

        $id = $created->json('data.id');
        $this->assertNotEmpty($id);
        $this->assertDatabaseHas('home_quick_links', ['id' => $id, 'slug' => 'learn']);

        // Duplicate slugs are rejected; updating the same row with its own slug is not.
        $this->postJson('/api/admin/home/quick-links', [
            'slug' => 'learn', 'title' => 'Duplicate', 'href' => '/learn',
        ])->assertStatus(422);

        $this->putJson("/api/admin/home/quick-links/{$id}", [
            'title' => 'Learning Hub', 'slug' => 'learn', 'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.title', 'Learning Hub')
            ->assertJsonPath('data.is_active', false);

        $second = $this->quickLink(['slug' => 'health', 'title' => 'Healthcare', 'sort_order' => 1]);
        $this->putJson('/api/admin/home/quick-links/reorder', ['ids' => [$id, $second->id]])
            ->assertOk()
            ->assertJsonPath('data.0.id', $id)
            ->assertJsonPath('data.1.id', $second->id);
        $this->assertSame(0, $this->quickLinkToArray($id)['sort_order']);

        $this->putJson('/api/admin/home/quick-links/missing', ['title' => 'X'])->assertNotFound();
        $this->putJson('/api/admin/home/quick-links/reorder', ['ids' => 'nope'])->assertStatus(422);

        $this->deleteJson("/api/admin/home/quick-links/{$id}")->assertOk();
        $this->assertNotNull(DB::table('home_quick_links')->where('id', $id)->value('deleted_at'));
        $this->deleteJson("/api/admin/home/quick-links/{$id}")->assertNotFound();
    }

    /** @return array<string, mixed> */
    private function quickLinkToArray(string $id): array
    {
        return (array) DB::table('home_quick_links')->where('id', $id)->first();
    }

    public function test_quick_link_validation_blocks_external_urls_and_markup(): void
    {
        $this->superAdmin();

        foreach ([
            'javascript:alert(1)', 'https://evil.example', '//evil.example',
            '/\\evil.example', '/%2Fevil.example', 'learn',
        ] as $href) {
            $this->postJson('/api/admin/home/quick-links', [
                'slug' => 'unsafe-'.Str::random(6),
                'title' => 'Unsafe',
                'href' => $href,
            ])->assertStatus(422);
        }

        $this->postJson('/api/admin/home/quick-links', [
            'slug' => 'unsafe-icon', 'title' => 'Unsafe', 'href' => '/learn',
            'icon' => '<script>alert(1)</script>',
        ])->assertStatus(422);

        $this->postJson('/api/admin/home/quick-links', [
            'slug' => 'unsafe-gradient', 'title' => 'Unsafe', 'href' => '/learn',
            'gradient' => 'url(javascript:alert(1));',
        ])->assertStatus(422);

        $this->postJson('/api/admin/home/quick-links', [
            'slug' => 'valid-internal',
            'title' => 'Courses',
            'icon' => 'GraduationCap',
            'href' => '/learn?ref=home&utm=icons',
        ])->assertStatus(201);
    }

    public function test_homepage_uses_active_quick_links_in_admin_order(): void
    {
        $this->quickLink(['slug' => 'z-last', 'title' => 'Last', 'sort_order' => 9]);
        $this->quickLink(['slug' => 'a-first', 'title' => 'First', 'sort_order' => 1, 'href' => '/healthcare']);
        $this->quickLink(['slug' => 'hidden', 'title' => 'Hidden', 'sort_order' => 0, 'is_active' => false]);

        $this->get('/')->assertOk()->assertInertia(function (Assert $page) {
            $page->component('Home/Index')
                ->has('quickLinks', 2)
                ->where('quickLinks.0.slug', 'a-first')
                ->where('quickLinks.0.href', '/healthcare')
                ->where('quickLinks.1.slug', 'z-last');
        });
    }

    public function test_dashboard_receives_the_same_admin_owned_quick_links(): void
    {
        $this->quickLink(['slug' => 'dashboard-learn', 'title' => 'Dashboard Learn', 'href' => '/learn', 'sort_order' => 2]);
        $this->quickLink(['slug' => 'dashboard-hotels', 'title' => 'Dashboard Hotels', 'icon' => 'Hotel', 'gradient' => 'from-violet-500 to-purple-600', 'href' => '/hotels', 'sort_order' => 1]);

        $this->superAdmin();

        $this->get('/dashboard')
            ->assertOk()
            ->assertInertia(function (Assert $page) {
                $page->component('Dashboard')
                    ->has('quickLinks', 2)
                    ->where('quickLinks.0.slug', 'dashboard-hotels')
                    ->where('quickLinks.1.slug', 'dashboard-learn');
            });
    }

    // ── G4 / G17: CMS-owned banners ────────────────────────────────────────

    public function test_public_banner_api_filters_by_slot_and_publication_state(): void
    {
        $this->banner(['title' => 'Hero', 'position' => 'homepage']);
        $this->banner(['title' => 'Side Top', 'position' => 'side_top']);
        $this->banner(['title' => 'Draft', 'position' => 'homepage', 'status' => 'draft']);
        $this->banner(['title' => 'Inactive', 'position' => 'homepage', 'is_active' => false]);
        $this->banner(['title' => 'Future', 'position' => 'homepage', 'starts_at' => now()->addDay()]);
        $this->banner(['title' => 'Expired', 'position' => 'homepage', 'ends_at' => now()->subDay()]);
        $this->banner(['title' => 'Deleted', 'position' => 'homepage', 'deleted_at' => now()]);

        $homepage = $this->getJson('/api/cms/banners/public?position=homepage')
            ->assertOk()
            ->json('data');

        $this->assertSame(['Hero'], array_column($homepage, 'title'));
        $this->assertSame('Descriptive campaign image alt text', $homepage[0]['alt_text']);
        $this->assertSame('Real CMS subtitle', $homepage[0]['subtitle']);
        $this->assertSame('Shop now', $homepage[0]['cta_label']);

        $this->assertSame(
            ['Side Top'],
            array_column($this->getJson('/api/cms/banners/public?position=side_top')->json('data'), 'title')
        );
    }

    public function test_banner_admin_rejects_protocol_relative_and_unsafe_urls(): void
    {
        $this->superAdmin();

        foreach (['//evil.example', '/\\evil.example', 'javascript:alert(1)', 'data:text/html,x'] as $url) {
            $this->postJson('/api/admin/cms/banners', [
                'title' => 'Unsafe campaign',
                'link_url' => $url,
            ])->assertStatus(422);
        }

        $this->postJson('/api/admin/cms/banners', [
            'title' => 'Safe campaign',
            'link_url' => '/products?ref=banner',
            'alt_text' => 'Safe descriptive alt text',
            'position' => 'side_top',
            'icon' => 'learn',
        ])->assertStatus(201);

        $this->postJson('/api/admin/cms/banners', [
            'title' => 'Sponsor campaign',
            'link_url' => 'https://sponsor.example/campaign',
        ])->assertStatus(201);
    }

    public function test_homepage_side_banners_are_cms_rows_not_compiled_constants(): void
    {
        $this->banner(['title' => 'Hero', 'position' => 'homepage']);
        $this->banner([
            'title' => 'CMS Side Top', 'subtitle' => 'Top slot copy',
            'cta_label' => 'Go', 'position' => 'side_top',
            'icon' => 'learn', 'alt_text' => 'Top slot alt',
        ]);
        $this->banner([
            'title' => 'CMS Side Bottom', 'position' => 'side_bottom',
            'icon' => 'health', 'alt_text' => null,
        ]);
        $this->banner(['title' => 'Draft Side', 'position' => 'side_bottom', 'status' => 'draft']);
        $this->banner(['title' => 'Expired Side', 'position' => 'side_bottom', 'ends_at' => now()->subDay()]);

        $this->get('/')->assertOk()->assertInertia(function (Assert $page) {
            $page->component('Home/Index')
                ->has('sideBanners', 2)
                ->where('sideBanners.0.title', 'CMS Side Bottom')
                ->where('sideBanners.0.icon', 'health')
                ->where('sideBanners.0.alt_text', 'CMS Side Bottom')
                ->where('sideBanners.1.title', 'CMS Side Top')
                ->where('sideBanners.1.cta', 'Go')
                ->where('sideBanners.1.alt_text', 'Top slot alt');
        });
    }

    // ── G5: featured products ──────────────────────────────────────────────

    public function test_featured_products_lead_the_home_rail_and_honour_the_api_filter(): void
    {
        $pinned = $this->product(['name' => 'Pinned product', 'featured' => true, 'rating' => 1]);
        $this->product(['name' => 'Top rated', 'featured' => false, 'rating' => 5]);
        $this->product(['name' => 'Regular', 'featured' => false, 'rating' => 4]);

        $this->get('/')->assertOk()->assertInertia(function (Assert $page) {
            $page->component('Home/Index')
                ->has('sections.featured', 3)
                ->where('sections.featured.0.title', 'Pinned product')
                ->where('sections.featured.0.badge', 'Featured');
        });

        $featured = $this->getJson('/api/products?featured=true')->assertOk()->json('data');
        $this->assertSame([$pinned->id], array_column($featured, 'id'));

        $unpinned = $this->getJson('/api/products?featured=false')->assertOk()->json('data');
        $this->assertCount(2, $unpinned);
        $this->assertNotContains($pinned->id, array_column($unpinned, 'id'));

        // "false" must not be treated as a truthy string.
        $this->getJson('/api/products?featured=0')->assertOk()->assertJsonCount(2, 'data');
    }

    // ── G9: flash sales ────────────────────────────────────────────────────

    public function test_flash_sale_scheduling_is_validated_and_reversible(): void
    {
        $this->superAdmin();
        $deal = $this->deal(['price' => 100]);

        $this->postJson("/api/admin/flash-sales/{$deal->id}/schedule", [
            'flash_price' => 120, 'ends_at' => now()->addDay()->toDateTimeString(),
        ])->assertStatus(422);

        $this->postJson("/api/admin/flash-sales/{$deal->id}/schedule", [
            'flash_price' => 80, 'ends_at' => now()->subDay()->toDateTimeString(),
        ])->assertStatus(422);

        $this->postJson("/api/admin/flash-sales/{$deal->id}/schedule", [
            'flash_price' => 80,
            'starts_at' => now()->addDays(2)->toDateTimeString(),
            'ends_at' => now()->addDay()->toDateTimeString(),
        ])->assertStatus(422);

        $this->postJson("/api/admin/flash-sales/{$deal->id}/schedule", [
            'flash_price' => 80, 'ends_at' => now()->addDay()->toDateTimeString(),
        ])->assertOk()->assertJsonPath('data.deal_type', NeedItem::DEAL_FLASH);

        $this->assertSame('80.00', (string) $deal->fresh()->flash_price);
        $this->getJson('/api/admin/flash-sales')->assertOk()
            ->assertJsonFragment(['id' => $deal->id]);

        $this->postJson("/api/admin/flash-sales/{$deal->id}/cancel", [])->assertOk()
            ->assertJsonPath('data.deal_type', NeedItem::DEAL_STANDARD)
            ->assertJsonPath('data.flash_price', null);

        $this->postJson('/api/admin/flash-sales/'.Str::uuid().'/schedule', [
            'flash_price' => 80, 'ends_at' => now()->addDay()->toDateTimeString(),
        ])->assertNotFound();
    }

    public function test_unpublished_deals_cannot_be_scheduled_as_flash_sales(): void
    {
        $this->superAdmin();
        $draft = $this->deal(['status' => NeedItem::STATUS_DRAFT]);
        $hidden = $this->deal(['is_available' => false]);

        foreach ([$draft, $hidden] as $deal) {
            $this->postJson("/api/admin/flash-sales/{$deal->id}/schedule", [
                'flash_price' => 10, 'ends_at' => now()->addDay()->toDateTimeString(),
            ])->assertStatus(422);
        }
    }

    public function test_live_flash_scope_only_returns_open_published_windows(): void
    {
        $live = $this->deal([
            'deal_type' => NeedItem::DEAL_FLASH,
            'flash_price' => 80,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
        ]);

        $this->deal([
            'deal_type' => NeedItem::DEAL_FLASH, 'flash_price' => 80,
            'starts_at' => now()->subDay(), 'ends_at' => now()->subHour(),
        ]); // expired
        $this->deal([
            'deal_type' => NeedItem::DEAL_FLASH, 'flash_price' => 80,
            'starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2),
        ]); // future
        $this->deal([
            'deal_type' => NeedItem::DEAL_FLASH, 'flash_price' => 80,
            'ends_at' => null,
        ]); // endless window is not "limited time"
        $this->deal([
            'deal_type' => NeedItem::DEAL_FLASH, 'flash_price' => 80,
            'status' => NeedItem::STATUS_DRAFT, 'ends_at' => now()->addHour(),
        ]); // unpublished
        $this->deal(['deal_type' => NeedItem::DEAL_STANDARD, 'ends_at' => now()->addHour()]);

        $this->assertSame(
            [$live->id],
            NeedItem::liveFlashSales()->pluck('id')->all()
        );
    }

    public function test_homepage_and_public_deals_only_promote_live_flash_windows(): void
    {
        $live = $this->deal([
            'name' => 'Live flash deal',
            'deal_type' => NeedItem::DEAL_FLASH,
            'flash_price' => 80,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
        ]);
        $expired = $this->deal([
            'name' => 'Expired flash deal',
            'deal_type' => NeedItem::DEAL_FLASH,
            'flash_price' => 80,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->subHour(),
        ]);
        $standard = $this->deal(['name' => 'Evergreen deal']);

        $this->get('/')->assertOk()->assertInertia(function (Assert $page) use ($live) {
            $page->component('Home/Index')
                ->has('sections.flashDeals', 1)
                ->where('sections.flashDeals.0.id', $live->id)
                ->where('sections.flashDeals.0.price', 80)
                ->where('sections.flashDeals.0.originalPrice', 100)
                ->where('sections.flashDeals.0.badge', 'Flash Sale')
                ->whereType('sections.flashDeals.0.endsAt', 'string');
        });

        $flash = $this->getJson('/api/deals?deal_type=flash')->assertOk()->json('data');
        $this->assertSame([$live->id], array_column($flash, 'id'));

        $evergreen = $this->getJson('/api/deals?deal_type=standard')->assertOk()->json('data');
        $ids = array_column($evergreen, 'id');
        $this->assertContains($standard->id, $ids);
        $this->assertNotContains($live->id, $ids);
        $this->assertNotContains($expired->id, $ids);
    }

    // ── Seeder idempotency ─────────────────────────────────────────────────

    public function test_home_merchandising_seeder_is_idempotent_and_preserves_admin_edits(): void
    {
        $this->deal();
        $this->deal();
        $this->deal();
        $this->deal();
        $this->deal();

        $this->seed(HomeMerchandisingSeeder::class);

        $this->assertSame(10, DB::table('home_quick_links')->whereNull('deleted_at')->count());
        $this->assertSame(
            4,
            DB::table('cms_banners')->whereIn('position', ['side_top', 'side_bottom'])->count()
        );
        $this->assertSame(3, DB::table('need_items')->where('deal_type', NeedItem::DEAL_FLASH)->count());

        // An admin edit must survive a re-seed.
        DB::table('home_quick_links')->where('slug', 'learn')->update([
            'title' => 'Admin renamed',
            'href' => '/learn?from=admin',
        ]);

        $this->seed(HomeMerchandisingSeeder::class);

        $this->assertSame(10, DB::table('home_quick_links')->whereNull('deleted_at')->count());
        $this->assertSame(
            4,
            DB::table('cms_banners')->whereIn('position', ['side_top', 'side_bottom'])->count()
        );
        $this->assertSame(3, DB::table('need_items')->where('deal_type', NeedItem::DEAL_FLASH)->count());
        $this->assertSame(
            'Admin renamed',
            DB::table('home_quick_links')->where('slug', 'learn')->value('title')
        );
    }
}
