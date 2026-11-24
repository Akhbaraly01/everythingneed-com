<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Spec: "he can even upload a picture but its optional it depend on that
 * particular service if image upload is required".
 *
 * Photo upload was already supported on every Request Your Need form, but
 * it was always optional and there was no way for a category to ask for a
 * photo. This adds a per-category switch, enforced server-side on submit
 * (drafts are exempt) and surfaced in the request form UI.
 *
 * A curated set of visual verticals is switched on so the behaviour is
 * visible on the live database without waiting for an admin to configure it.
 */
return new class extends Migration
{
    /** Categories where a photo is genuinely needed to quote the job. */
    private const PHOTO_REQUIRED_SLUGS = [
        // Vehicle Sales & Services vertical (real taxonomy slugs).
        'repairs-maintenance',
        'bodywork-painting',
        'vehicle-inspection',
        'diagnostics',
        'towing-roadside',
        'parts-accessories',
        // Transport + building verticals where a picture is needed to quote.
        'moving-services',
        'delivery-logistics',
        'property-maintenance',
        'interior-design',
        'landscaping',
        'furniture',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('need_categories')) {
            return;
        }

        if (! Schema::hasColumn('need_categories', 'requires_image')) {
            Schema::table('need_categories', function (Blueprint $table) {
                // No ->after(): this project runs on PostgreSQL, where the
                // column-order modifier is not supported.
                $table->boolean('requires_image')->default(false);
            });
        }

        if (Schema::hasColumn('need_categories', 'requires_image')) {
            DB::table('need_categories')
                ->whereIn('slug', self::PHOTO_REQUIRED_SLUGS)
                ->update(['requires_image' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('need_categories') && Schema::hasColumn('need_categories', 'requires_image')) {
            Schema::table('need_categories', function (Blueprint $table) {
                $table->dropColumn('requires_image');
            });
        }
    }
};
