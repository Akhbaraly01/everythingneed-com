<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds a `classification` column to the medicines table to support
 * the regulatory prescription classification system (Req 30):
 *   - OTC (Over-The-Counter): no prescription needed
 *   - Rx (Prescription-only): requires a valid prescription
 *   - Controlled: controlled substance, stricter handling
 *
 * Also adds an `active_ingredient` column for better search/discovery.
 *
 * The existing `requires_prescription` boolean is kept for backward
 * compatibility — it is derived from classification (Rx/Controlled = true).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('medicines', 'classification')) {
            Schema::table('medicines', function (Blueprint $table) {
                $table->string('classification', 20)->default('OTC')->after('requires_prescription');
                $table->string('active_ingredient', 255)->nullable()->after('generic_name');
            });
        }

        // Backfill classification from requires_prescription
        DB::statement("
            UPDATE medicines
            SET classification = CASE
                WHEN requires_prescription = true THEN 'Rx'
                ELSE 'OTC'
            END
            WHERE classification = 'OTC' AND requires_prescription = true
        ");
    }

    public function down(): void
    {
        if (Schema::hasColumn('medicines', 'classification')) {
            Schema::table('medicines', function (Blueprint $table) {
                $table->dropColumn(['classification', 'active_ingredient']);
            });
        }
    }
};
