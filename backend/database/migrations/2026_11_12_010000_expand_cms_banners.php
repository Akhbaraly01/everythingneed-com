<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 16 (G4/G6): make homepage promotional banners fully CMS-managed.
 *
 * Previously only title / image_url / link_url / sort_order / is_active were
 * stored; subtitle, CTA label, gradient, icon, alt text, mobile image,
 * scheduling and draft status were hardcoded in BannerSlider.tsx.
 *
 * Additive only — no existing column is changed or dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_banners', function (Blueprint $table) {
            $table->string('subtitle')->nullable()->after('title');
            $table->string('cta_label')->nullable()->after('subtitle');
            $table->string('mobile_image_url')->nullable()->after('image_url');
            $table->string('alt_text')->nullable()->after('mobile_image_url');
            $table->string('gradient')->nullable()->after('alt_text');
            $table->string('icon')->nullable()->after('gradient');
            $table->string('image_position')->nullable()->after('icon');
            $table->string('background')->nullable()->after('image_position');
            $table->timestamp('starts_at')->nullable()->after('background');
            $table->timestamp('ends_at')->nullable()->after('starts_at');
            $table->string('status')->default('published')->after('ends_at');
            $table->index(['is_active', 'status', 'sort_order'], 'cms_banners_public_idx');
        });
    }

    public function down(): void
    {
        Schema::table('cms_banners', function (Blueprint $table) {
            $table->dropIndex('cms_banners_public_idx');
            $table->dropColumn([
                'subtitle', 'cta_label', 'mobile_image_url', 'alt_text',
                'gradient', 'icon', 'image_position', 'background',
                'starts_at', 'ends_at', 'status',
            ]);
        });
    }
};
