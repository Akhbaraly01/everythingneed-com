<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Local test-artifact sweep (Home experience pass).
 *
 * Browser/e2e sessions accumulate synthetic rows on the dev database —
 * "E2E Aid 179…", "Lb3 smoke 17…", "E2E logo gig pkg-…" — and newest-first
 * storefront queries (Home orders products by created_at desc) then surface
 * them ahead of the real demo catalogue. Hides them the reversible way each
 * schema allows: storefront flag off (products, job posts), moderation status
 * down (courses, service definitions), soft delete (aid, needs categories,
 * need items/requests, learn feed posts). Never hard deletes; genuine demo
 * and user-created rows are untouched.
 *
 * Idempotent — re-run after any test session:
 *   php artisan db:seed --class=TestDataArtifactSeeder --force
 */
class TestDataArtifactSeeder extends Seeder
{
    /** Title/name families browser and smoke runs create. */
    private const JUNK_TITLE_PATTERNS = ['E2E %', 'Playwright %', 'Lb3 smoke %'];

    public function run(): void
    {
        $now = now();

        $byTitle = function (string $column): callable {
            return function ($query) use ($column): void {
                foreach (self::JUNK_TITLE_PATTERNS as $pattern) {
                    $query->orWhere($column, 'like', $pattern);
                }
            };
        };

        $this->hidden('products', 'name', fn ($query) => $query->where($byTitle('name')),
            ['is_active' => false, 'updated_at' => $now],
        );

        $this->hidden('service_definitions', 'name', fn ($query) => $query->where($byTitle('name')),
            ['status' => 'draft', 'updated_at' => $now],
        );

        $this->hidden('courses', 'title', fn ($query) => $query->where($byTitle('title')),
            ['status' => 'draft', 'updated_at' => $now],
        );

        $this->hidden('aid_requests', 'title', fn ($query) => $query->where($byTitle('title')),
            ['deleted_at' => $now],
        );

        $this->hidden('need_items', 'name', fn ($query) => $query->where($byTitle('name')),
            ['deleted_at' => $now],
        );

        $this->hidden('need_requests', 'title', fn ($query) => $query->where($byTitle('title')),
            ['deleted_at' => $now],
        );

        // The Home "submit your need" rail reads /api/need-categories and was
        // 70/76 junk rows; the /learn community feed reads approved posts.
        $this->hidden('need_categories', 'name', fn ($query) => $query->where($byTitle('name')),
            ['deleted_at' => $now],
        );

        $this->hidden('learn_posts', 'title', fn ($query) => $query->where($byTitle('title')),
            ['deleted_at' => $now],
        );

        $this->hidden('job_posts', 'title', fn ($query) => $query->where($byTitle('title')),
            ['is_active' => false, 'updated_at' => $now],
        );
    }

    /**
     * Apply $updates to junk rows of $table that are not hidden yet, and
     * report the count. Extra scope (the visibility column check) keeps the
     * operation idempotent.
     */
    private function hidden(string $table, string $column, callable $junkScope, array $updates): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $query = DB::table($table)->where($junkScope);

        $visibilityGuard = match ($table) {
            'products' => fn ($q) => $q->where('is_active', true),
            'service_definitions' => fn ($q) => $q->where('status', 'active'),
            'courses' => fn ($q) => $q->where('status', 'published'),
            'job_posts' => fn ($q) => $q->where('is_active', true),
            'aid_requests', 'need_items', 'need_requests', 'need_categories', 'learn_posts' => fn ($q) => $q->whereNull('deleted_at'),
            default => null,
        };

        if ($visibilityGuard !== null) {
            $visibilityGuard($query);
        }

        $count = $query->update($updates);

        if ($count > 0) {
            $this->command?->info("TestDataArtifactSeeder: hid {$count} {$table} test rows.");
        }
    }
}
