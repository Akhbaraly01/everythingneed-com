<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the 4th consultation mode "virtual_at_center" and the "self_service"
 * flow type to the healthcare system.
 *
 * The existing consultation_type column on health_tickets is varchar(20)
 * which already accommodates the new value — no schema change needed there.
 *
 * This migration:
 * 1. Adds a `flow_type` column to health_tickets to distinguish
 *    "self_service" (patient self-books without a doctor) from
 *    "provider_assigned" (the traditional flow).
 * 2. Adds `virtual_center_fee` to the doctors table for the new mode.
 * 3. Updates the availability engine's consultation_type constraint
 *    by ensuring the column can accept 'virtual_at_center'.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Add flow_type to health_tickets
        if (!Schema::hasColumn('health_tickets', 'flow_type')) {
            Schema::table('health_tickets', function (Blueprint $table) {
                $table->string('flow_type', 30)->default('provider_assigned')->after('is_random_assignment');
            });
        }

        // 2. Add virtual_center_fee to doctors
        if (!Schema::hasColumn('doctors', 'virtual_center_fee')) {
            Schema::table('doctors', function (Blueprint $table) {
                $table->decimal('virtual_center_fee', 10, 2)->nullable()->after('virtual_fee');
            });
        }

        // 3. Ensure doctor_availability_rules consultation_type can accept the new value
        // (already varchar(20), no change needed — just document it)
        // 4. Add 'virtual_at_center' and 'self_service' to any enum-like constraints
        // PostgreSQL varchar columns don't need enum migration

        // 5. Seed some virtual_center_fee values for existing doctors
        DB::statement("
            UPDATE doctors
            SET virtual_center_fee = COALESCE(virtual_fee, consultation_fee)
            WHERE virtual_center_fee IS NULL
        ");
    }

    public function down(): void
    {
        if (Schema::hasColumn('health_tickets', 'flow_type')) {
            Schema::table('health_tickets', function (Blueprint $table) {
                $table->dropColumn('flow_type');
            });
        }

        if (Schema::hasColumn('doctors', 'virtual_center_fee')) {
            Schema::table('doctors', function (Blueprint $table) {
                $table->dropColumn('virtual_center_fee');
            });
        }
    }
};
