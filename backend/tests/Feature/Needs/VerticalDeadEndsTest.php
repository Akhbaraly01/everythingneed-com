<?php

namespace Tests\Feature\Needs;

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Needs\Entities\NeedItem;
use Tests\TestCase;

/**
 * NEEDS-006A breadth audit (five remaining verticals) dead ends:
 *
 * 1. Seeded deal cards 500'd (raw-inserted rows had slug = NULL, and the
 *    legacy-UUID route built a canonical URL from it).
 * 2. /api/deals filtered status='published' while raw inserts defaulted to
 *    'draft' → the deals grids were permanently empty on fresh installs.
 * 3. jobs/Show.tsx "View company →" never rendered (JobsPageController::show
 *    never loaded companyProfile, so the key was absent from the payload).
 * 4. Food's hardcoded cuisine dropdown offered values that never match the
 *    seeded restaurants → guaranteed empty results.
 * 5. The needs hub Construction rail could never render (no worker matching
 *    worker_type '%construct%' was ever seeded).
 * 6. Demo jobs had no Company row at all, so even a loaded relation was null.
 */
class VerticalDeadEndsTest extends TestCase
{
    /** DemoDataSeeder reads users->first() (fresh installs have one by then). */
    private function seedDemo(): void
    {
        $this->createUser();
        $this->seed(\Database\Seeders\DemoDataSeeder::class);
    }

    public function test_seeded_deals_carry_published_status_and_canonical_slugs(): void
    {
        $this->seedDemo();

        $items = DB::table('need_items')->get();
        $this->assertNotEmpty($items, 'DemoDataSeeder must create need items');

        foreach ($items as $item) {
            $this->assertNotNull($item->slug, "Seeded deal '{$item->name}' must have a slug");
            $this->assertSame('published', $item->status, "Seeded deal '{$item->name}' must be listed");
        }
    }

    public function test_seeded_deal_uuid_redirects_to_slug_and_null_slug_never_500s(): void
    {
        $this->seedDemo();
        $deal = NeedItem::firstOrFail();

        // Canonical path: UUID 301s to the slug URL.
        $this->get("/deals/{$deal->id}")
            ->assertRedirect("/deals/{$deal->slug}");

        // Defensive path: legacy rows with a null slug are served directly
        // (previously route('deals.show', null) threw a 500).
        DB::table('need_items')->where('id', $deal->id)->update(['slug' => null]);
        $this->get("/deals/{$deal->id}")->assertOk();
    }

    public function test_deals_api_serves_seeded_published_deals(): void
    {
        $this->seedDemo();

        $rows = $this->getJson('/api/deals')->assertOk()->json('data');
        $ids = array_column($rows, 'id');

        foreach (DB::table('need_items')->pluck('id') as $seededId) {
            $this->assertContains($seededId, $ids, 'Seeded published deals must reach /api/deals');
        }
    }

    public function test_job_detail_exposes_company_profile_for_the_view_company_link(): void
    {
        $this->createUser();
        $this->seed(\Database\Seeders\JobsDemoSeeder::class);

        $jobId = DB::table('job_posts')
            ->where('title', 'Senior Frontend Engineer')
            ->value('id');
        $this->assertNotNull($jobId);

        $this->get("/jobs/{$jobId}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('jobs/Show')
            ->where('job.company_profile.slug', 'accra-tech-hub'));
    }

    public function test_food_cuisine_options_match_seeded_restaurants(): void
    {
        $this->seedDemo();

        $expected = DB::table('restaurants')
            ->where('is_active', true)
            ->whereNotNull('cuisine_type')
            ->distinct()
            ->orderBy('cuisine_type')
            ->pluck('cuisine_type')
            ->all();
        $this->assertNotEmpty($expected);

        $this->get('/food')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('food/Index')
            ->where('cuisines', $expected));

        // Every offered option actually matches at least one restaurant.
        foreach ($expected as $cuisine) {
            $this->assertGreaterThan(
                0,
                DB::table('restaurants')
                    ->where('is_active', true)
                    ->where('cuisine_type', 'ilike', "%{$cuisine}%")
                    ->count(),
                "Cuisine option '{$cuisine}' must return restaurants"
            );
        }
    }

    public function test_needs_construction_rail_renders_with_seeded_worker(): void
    {
        $this->seed(\Database\Seeders\VerticalsDemoSeeder::class);

        $this->get('/needs')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('needs/Index')
            ->count('sections.construction', 1)
            ->where('sections.construction.0.url', fn ($url) => str_starts_with((string) $url, '/building-services')));
    }
}
