<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Applies the category-driven photo policy after every taxonomy seeder has
 * created its categories. The migration handles existing databases; this
 * seeder makes a fresh `migrate:fresh --seed` produce the same policy.
 *
 * Idempotent: only switches ON the curated visual verticals, never turns an
 * admin's custom configuration off.
 */
class NeedCategoryPhotoPolicySeeder extends Seeder
{
    /** @var list<string> */
    public const PHOTO_REQUIRED_SLUGS = [
        'repairs-maintenance',
        'bodywork-painting',
        'vehicle-inspection',
        'diagnostics',
        'towing-roadside',
        'parts-accessories',
        'moving-services',
        'delivery-logistics',
        'property-maintenance',
        'interior-design',
        'landscaping',
        'furniture',
    ];

    public function run(): void
    {
        if (! Schema::hasTable('need_categories') || ! Schema::hasColumn('need_categories', 'requires_image')) {
            return;
        }

        DB::table('need_categories')
            ->whereIn('slug', self::PHOTO_REQUIRED_SLUGS)
            ->update(['requires_image' => true]);
    }
}
