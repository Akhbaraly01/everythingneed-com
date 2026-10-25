<?php

namespace Tests\Feature\Seed;

use Database\Seeders\TestDataArtifactSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Home experience pass: browser/e2e artifacts leave synthetic rows behind
 * ("E2E Aid 179…", "Lb3 smoke 17…", "E2E logo gig pkg-…") which then
 * dominate newest-first storefront queries. The sweep hides them reversibly
 * per schema (flag/status/soft delete) and never touches real demo or
 * user-created rows. Idempotent.
 */
class TestDataArtifactSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_junk_rows_are_hidden_and_real_records_survive(): void
    {
        $vendor = $this->createVendor($this->createVendorUser());
        $user = $this->createUser();

        $junkProductId = (string) Str::uuid();
        $realProductId = (string) Str::uuid();
        DB::table('products')->insert([
            [
                'id' => $junkProductId,
                'vendor_id' => $vendor->id,
                'name' => 'E2E Gallery Product 1792378415846',
                'category' => 'electronics',
                'price' => 10,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $realProductId,
                'vendor_id' => $vendor->id,
                'name' => 'Handwoven Market Basket',
                'category' => 'home-garden',
                'price' => 25,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $junkCourseId = (string) Str::uuid();
        $realCourseId = (string) Str::uuid();
        DB::table('courses')->insert([
            [
                'id' => $junkCourseId,
                'title' => 'E2E Playback Course 1792203924472',
                'slug' => 'e2e-playback-course-1792203924472-junk',
                'description' => 'Artifact created by a browser run.',
                'category' => 'Technology',
                'instructor_name' => 'Test Runner',
                'price' => 0,
                'status' => 'published',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $realCourseId,
                'title' => 'Practical Bookkeeping for Vendors',
                'slug' => 'practical-bookkeeping-for-vendors',
                'description' => 'Demo course seeded for local development.',
                'category' => 'Business',
                'instructor_name' => 'Ama Mensah',
                'price' => 40,
                'status' => 'published',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $junkAidId = (string) Str::uuid();
        $realAidId = (string) Str::uuid();
        DB::table('aid_requests')->insert([
            [
                'id' => $junkAidId,
                'user_id' => $user->id,
                'title' => 'E2E Aid 1792631002795',
                'description' => 'Artifact created by a browser run.',
                'goal_amount' => 100,
                'status' => 'approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $realAidId,
                'user_id' => $user->id,
                'title' => 'DEMO: Clinic roof repair for the rainy season',
                'description' => 'Demo aid campaign seeded for local development.',
                'goal_amount' => 2500,
                'status' => 'approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $junkServiceId = (string) Str::uuid();
        $realServiceId = (string) Str::uuid();
        DB::table('service_definitions')->insert([
            [
                'id' => $junkServiceId,
                'name' => 'E2E Window Cleaning 1791656087945',
                'category' => 'cleaning',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $realServiceId,
                'name' => 'Solar Panel Maintenance Visit',
                'category' => 'energy',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $junkCategoryId = (string) Str::uuid();
        $realCategoryId = (string) Str::uuid();
        DB::table('need_categories')->insert([
            [
                'id' => $junkCategoryId,
                'name' => 'E2E gigs pkg-1792129542131-155',
                'slug' => 'e2e-gigs-pkg-1792129542131-155',
                'icon' => 'briefcase',
                'color' => '#3B82F6',
                'is_active' => true,
            ],
            [
                'id' => $realCategoryId,
                'name' => 'Event Planning',
                'slug' => 'event-planning',
                'icon' => 'calendar',
                'color' => '#F59E0B',
                'is_active' => true,
            ],
        ]);

        $junkPostId = (string) Str::uuid();
        $realPostId = (string) Str::uuid();
        DB::table('learn_posts')->insert([
            [
                'id' => $junkPostId,
                'user_id' => $user->id,
                'title' => 'E2E clip 1792131448407',
                'content' => 'Artifact created by a browser run.',
                'category' => 'business',
                'author_name' => 'Test Runner',
                'status' => 'approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $realPostId,
                'user_id' => $user->id,
                'title' => 'How to price a home service call',
                'content' => 'Demo post seeded for local development.',
                'category' => 'business',
                'author_name' => 'Ama Mensah',
                'status' => 'approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $junkJobId = (string) Str::uuid();
        $realJobId = (string) Str::uuid();
        DB::table('job_posts')->insert([
            [
                'id' => $junkJobId,
                'user_id' => $user->id,
                'title' => 'E2E dispatcher 1792131448408',
                'description' => 'Artifact created by a browser run.',
                'company' => 'Test Runner',
                'location' => 'Accra',
                'job_type' => 'full_time',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $realJobId,
                'user_id' => $user->id,
                'title' => 'Warehouse lead for a family grocer',
                'description' => 'Demo job seeded for local development.',
                'company' => 'Kojo Organic Farms',
                'location' => 'Kumasi',
                'job_type' => 'full_time',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->seed(TestDataArtifactSeeder::class);

        $this->assertFalse((bool) DB::table('products')->where('id', $junkProductId)->value('is_active'));
        $this->assertTrue((bool) DB::table('products')->where('id', $realProductId)->value('is_active'));

        $this->assertSame('draft', DB::table('courses')->where('id', $junkCourseId)->value('status'));
        $this->assertSame('published', DB::table('courses')->where('id', $realCourseId)->value('status'));

        $this->assertNotNull(DB::table('aid_requests')->where('id', $junkAidId)->value('deleted_at'));
        $this->assertNull(DB::table('aid_requests')->where('id', $realAidId)->value('deleted_at'));

        $this->assertSame('draft', DB::table('service_definitions')->where('id', $junkServiceId)->value('status'));
        $this->assertSame('active', DB::table('service_definitions')->where('id', $realServiceId)->value('status'));

        $this->assertNotNull(DB::table('need_categories')->where('id', $junkCategoryId)->value('deleted_at'));
        $this->assertNull(DB::table('need_categories')->where('id', $realCategoryId)->value('deleted_at'));

        $this->assertNotNull(DB::table('learn_posts')->where('id', $junkPostId)->value('deleted_at'));
        $this->assertNull(DB::table('learn_posts')->where('id', $realPostId)->value('deleted_at'));
        $this->assertSame('approved', DB::table('learn_posts')->where('id', $realPostId)->value('status'));

        $this->assertFalse((bool) DB::table('job_posts')->where('id', $junkJobId)->value('is_active'));
        $this->assertTrue((bool) DB::table('job_posts')->where('id', $realJobId)->value('is_active'));

        // Reruns flip nothing twice (guards scope on the visible state).
        $this->seed(TestDataArtifactSeeder::class);
        $this->assertFalse((bool) DB::table('products')->where('id', $junkProductId)->value('is_active'));
        $this->assertSame('published', DB::table('courses')->where('id', $realCourseId)->value('status'));
        $this->assertNotNull(DB::table('need_categories')->where('id', $junkCategoryId)->value('deleted_at'));
        $this->assertNotNull(DB::table('learn_posts')->where('id', $junkPostId)->value('deleted_at'));
        $this->assertFalse((bool) DB::table('job_posts')->where('id', $junkJobId)->value('is_active'));
    }
}
