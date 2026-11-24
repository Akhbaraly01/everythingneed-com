<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * G2 + G3: server-backed product views and real trending.
 *
 * G2 — Recently Viewed becomes server-backed:
 *   • recently_viewed.user_id is now nullable (guests tracked by session_id).
 *   • session_id column added so anonymous viewers build a trail too.
 *   • entity_type defaults to 'product' for the common case.
 *
 * G3 — Trending becomes real:
 *   • products.view_count: denormalised counter incremented on each view.
 *   • products.trending_score: rolling score computed from views + orders
 *     over the last 7 days (see TrendingService). Higher = hotter.
 *
 * Both columns are additive and default to zero so existing rows are valid.
 */
return new class extends Migration {
    public function up(): void
    {
        // G2: let guests have a recently-viewed trail.
        Schema::table('recently_viewed', function (Blueprint $table) {
            if (Schema::hasColumn('recently_viewed', 'user_id')) {
                $table->uuid('user_id')->nullable()->change();
            }
            if (! Schema::hasColumn('recently_viewed', 'session_id')) {
                $table->string('session_id', 128)->nullable()->after('user_id');
                $table->index(['session_id', 'entity_type', 'entity_id'], 'rv_session_idx');
            }
        });

        // G3: denormalised counters on products.
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'view_count')) {
                $table->unsignedInteger('view_count')->default(0)->after('rating');
            }
            if (! Schema::hasColumn('products', 'trending_score')) {
                $table->decimal('trending_score', 8, 2)->default(0)->after('view_count');
                $table->index(['is_active', 'trending_score'], 'products_trending_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'trending_score')) {
                $table->dropIndex('products_trending_idx');
                $table->dropColumn('trending_score');
            }
            if (Schema::hasColumn('products', 'view_count')) {
                $table->dropColumn('view_count');
            }
        });

        Schema::table('recently_viewed', function (Blueprint $table) {
            if (Schema::hasColumn('recently_viewed', 'session_id')) {
                $table->dropIndex('rv_session_idx');
                $table->dropColumn('session_id');
            }
        });
    }
};
