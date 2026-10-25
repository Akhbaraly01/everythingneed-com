<?php

namespace Tests\Feature\Performance;

use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Healthcare\Entities\Doctor;
use Modules\Products\Entities\Product;
use Modules\Vendors\Entities\Vendor;
use Tests\TestCase;

/**
 * PERF-001: N+1 / unbounded-list audit for the Home and Healthcare surfaces
 * changed in cycles 002-004. The detector is row-count independence: the SQL
 * issued for a request must not grow with the number of rows returned (an
 * un-eager-loaded relation or a per-row lookup shows up as a count delta
 * between a small and a large dataset). Absolute budgets then bound each
 * endpoint so a new unbounded query has to be justified against a number.
 */
class HomeHealthcareQueryBudgetTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> SQL captured since the last reset. */
    private array $queries = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        Cache::forget('rbac.matrix');

        DB::listen(function ($query): void {
            $this->queries[] = $query->sql;
        });
    }

    private function countQueries(callable $hit): int
    {
        $this->queries = [];
        $hit();

        return count($this->queries);
    }

    public function test_home_feed_query_count_is_independent_of_page_size(): void
    {
        $vendor = Vendor::factory()->create();
        Product::factory()->count(20)->create(['vendor_id' => $vendor->id]);

        $small = $this->countQueries(fn () => $this->getJson('/api/home/feed?per_page=2')->assertOk());
        $large = $this->countQueries(fn () => $this->getJson('/api/home/feed?per_page=12')->assertOk());
        fwrite(STDERR, "\n[PERF-001] home feed queries: per_page=2 -> {$small}, per_page=12 -> {$large}\n");

        // No per-row query: a page of 2 and a page of 12 cost the same SQL
        // (count + page select + eager-loaded vendor + variants).
        $this->assertSame($small, $large, 'home feed issues per-row queries (missing eager load)');
        $this->assertLessThanOrEqual(6, $large, 'home feed query budget exceeded');
    }

    public function test_doctors_index_query_count_is_independent_of_page_size(): void
    {
        foreach (range(1, 8) as $i) {
            Doctor::create([
                'full_name' => "Doctor {$i}",
                'specialization' => 'General Practice',
                'profession' => 'doctor',
                'qualification' => 'MBChB',
                'experience_years' => 5,
                'consultation_fee' => 50,
            ]);
        }

        $small = $this->countQueries(fn () => $this->getJson('/api/doctors?per_page=3')->assertOk());
        $large = $this->countQueries(fn () => $this->getJson('/api/doctors?per_page=15')->assertOk());
        fwrite(STDERR, "[PERF-001] doctors index queries: per_page=3 -> {$small}, per_page=15 -> {$large}\n");

        // DoctorResource is column-only, so both pages cost count + select.
        $this->assertSame($small, $large, 'doctors index issues per-row queries (missing eager load)');
        $this->assertLessThanOrEqual(4, $large, 'doctors index query budget exceeded');
    }

    public function test_home_page_query_count_is_independent_of_catalog_size(): void
    {
        $vendor = Vendor::factory()->create();
        Product::factory()->count(3)->create(['vendor_id' => $vendor->id]);

        // Warm the web kernel, then measure cold (cache flushed) so both
        // measurements walk the same query path.
        $this->get('/')->assertOk();
        Cache::flush();
        $small = $this->countQueries(fn () => $this->get('/')->assertOk());

        Product::factory()->count(9)->create(['vendor_id' => $vendor->id]);
        $this->get('/')->assertOk();
        Cache::flush();
        $large = $this->countQueries(fn () => $this->get('/')->assertOk());
        fwrite(STDERR, "[PERF-001] home page queries: 3 products -> {$small}, 12 products -> {$large}\n");

        // Rails are LIMIT/paginated and relations must be eager-loaded: the
        // page's SQL count cannot depend on how many rows the catalog holds.
        // Observed 2026-10-25: 27 cold; budget leaves room for one new rail
        // but fails loudly on per-row lookups (those move the count with
        // catalog size before they ever hit the cap).
        $this->assertSame($small, $large, 'home page issues per-row queries (missing eager load)');
        $this->assertLessThanOrEqual(40, $large, 'home page query budget exceeded');
    }
}
