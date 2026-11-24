<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 16 homepage merchandising.
 *
 * G8 — the homepage quick-link icon row becomes admin-owned data instead of
 *       a compiled-in VERTICALS array.
 * G9 — deals gain a real time-limited flash-sale window plus a server-owned
 *       promotional price (never trust a client-supplied price).
 *
 * Both changes are additive; existing rows keep their behaviour.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('home_quick_links')) {
            Schema::create('home_quick_links', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('slug')->unique();
                $table->string('title');
                $table->string('icon')->nullable();      // Lucide icon name, resolved client-side
                $table->string('gradient')->nullable();  // Tailwind `from-* to-*` classes
                $table->string('href');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
                $table->index(['is_active', 'sort_order'], 'home_quick_links_public_idx');
            });
        }

        if (Schema::hasTable('need_items')) {
            Schema::table('need_items', function (Blueprint $table) {
                if (! Schema::hasColumn('need_items', 'deal_type')) {
                    $table->string('deal_type', 24)->default('standard')->after('is_available');
                }
                if (! Schema::hasColumn('need_items', 'flash_price')) {
                    $table->decimal('flash_price', 12, 2)->nullable()->after('price');
                }
                if (! Schema::hasColumn('need_items', 'starts_at')) {
                    $table->timestamp('starts_at')->nullable()->after('flash_price');
                }
                if (! Schema::hasColumn('need_items', 'ends_at')) {
                    $table->timestamp('ends_at')->nullable()->after('starts_at');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('home_quick_links');

        if (Schema::hasTable('need_items')) {
            Schema::table('need_items', function (Blueprint $table) {
                foreach (['deal_type', 'flash_price', 'starts_at', 'ends_at'] as $column) {
                    if (Schema::hasColumn('need_items', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
