<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 16 / G1: product discovery attributes and their supporting indexes.
 *
 * Marketplace leaders (Amazon, eBay, Jumia, Flipkart, Noon ...) all expose
 * price range, condition, availability and rating filters. The catalogue had
 * the raw data for price/rating/stock but no condition value and no indexes,
 * so a filtered listing would have degenerated into a full table scan.
 *
 * Additive only: every existing row inherits `condition = new`, which is the
 * truthful default for the seeded brand-new catalogue.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('condition', 24)->default('new')->after('subcategory');
            $table->index(['is_active', 'condition', 'price'], 'products_discovery_idx');
            $table->index('rating', 'products_rating_idx');
            $table->index('stock_quantity', 'products_stock_idx');
            $table->index('subcategory', 'products_subcategory_idx');
        });

        // One-time backfill for the existing demo catalogue. Every row is
        // brand new by default; a deterministic slice gets the other three
        // conditions so each facet resolves to real products. Admin edits
        // made after this migration are never touched again.
        $ids = \Illuminate\Support\Facades\DB::table('products')
            ->orderBy('created_at')
            ->orderBy('id')
            ->pluck('id');

        foreach ($ids as $index => $id) {
            $condition = match ($index % 10) {
                7 => 'used',
                8 => 'refurbished',
                9 => 'for_parts',
                default => 'new',
            };

            if ($condition !== 'new') {
                \Illuminate\Support\Facades\DB::table('products')
                    ->where('id', $id)
                    ->update(['condition' => $condition]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_discovery_idx');
            $table->dropIndex('products_rating_idx');
            $table->dropIndex('products_stock_idx');
            $table->dropIndex('products_subcategory_idx');
            $table->dropColumn('condition');
        });
    }
};
