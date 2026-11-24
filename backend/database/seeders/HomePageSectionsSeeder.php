<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Home page builder defaults: the storefront scroll order from the Home
 * rebuild (products interleaved between category sections). Slugs map to
 * HomePageController section builders; `order` is the render sequence.
 * Idempotent: existing slugs are never duplicated, only missing ones added.
 */
class HomePageSectionsSeeder extends Seeder
{
    /**
     * @var list<array{name: string, slug: string}>
     */
    public const DEFAULTS = [
        ['name' => 'Featured Products', 'slug' => 'featured'],
        ['name' => 'Deals', 'slug' => 'deals'],
        ['name' => 'Services', 'slug' => 'services'],
        ['name' => 'Healthcare', 'slug' => 'healthcare'],
        ['name' => 'Jobs', 'slug' => 'jobs'],
        ['name' => 'Hotels', 'slug' => 'hotels'],
        ['name' => 'Transportation', 'slug' => 'transportation'],
        ['name' => 'Food', 'slug' => 'food'],
        ['name' => 'Agriculture', 'slug' => 'agriculture'],
        ['name' => 'Real Estate', 'slug' => 'real-estate'],
        ['name' => 'Building Services', 'slug' => 'building-services'],
        ['name' => 'Learn', 'slug' => 'learn'],
        ['name' => 'Flash Deals', 'slug' => 'flash-deals'],
        ['name' => 'Daily Deals', 'slug' => 'daily-deals'],
        ['name' => 'Recently Added', 'slug' => 'recently-added'],
    ];

    public function run(): void
    {
        $order = 0;
        foreach (self::DEFAULTS as $row) {
            $order++;
            $exists = DB::table('home_page_sections')->where('slug', $row['slug'])->exists();

            if ($exists) {
                continue;
            }

            DB::table('home_page_sections')->insert([
                'id' => (string) Str::uuid(),
                'name' => $row['name'],
                'slug' => $row['slug'],
                'is_active' => true,
                'order' => $order,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Storefront batch size for the interleaved product grid. Seeded only
        // when missing — Super Admin owns the value afterwards via Settings.
        // Set to 48 so the homepage shows ~100 products across the first two
        // batches (matching platforms like Booking.com, Amazon, etc).
        $hasBatch = DB::table('system_settings')->where('key', 'home.products_per_batch')->exists();
        if (! $hasBatch) {
            DB::table('system_settings')->insert([
                'id' => (string) Str::uuid(),
                'key' => 'home.products_per_batch',
                'value' => '48',
                'updated_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            Cache::forget('admin_system_settings');
            Cache::forget('home_products_per_batch');
        } else {
            // Update existing value to 48 if it's still the old default of 12
            $currentValue = DB::table('system_settings')->where('key', 'home.products_per_batch')->value('value');
            if ((int) $currentValue < 48) {
                DB::table('system_settings')->where('key', 'home.products_per_batch')->update(['value' => '48']);
                Cache::forget('home_products_per_batch');
                Cache::forget('admin_system_settings');
            }
        }
    }
}
