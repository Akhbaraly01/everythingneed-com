<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P0 building-services hardening:
 * - preserve the customer's budget/notes instead of silently dropping them;
 * - persist the currency and an optional idempotency key;
 * - make double-booking impossible at the database level.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('building_service_bookings', function (Blueprint $table): void {
            $table->string('currency', 3)->default('USD');
            $table->string('idempotency_key', 100)->nullable();
        });

        // Active slots are unique per worker. COALESCE keeps unknown times
        // deterministic; cancelled/completed/deleted rows release the slot.
        DB::statement(
            "CREATE UNIQUE INDEX building_service_bookings_active_slot_unique
             ON building_service_bookings (worker_id, scheduled_date, COALESCE(scheduled_time, '00:00:00'::time))
             WHERE worker_id IS NOT NULL
               AND deleted_at IS NULL
               AND status NOT IN ('cancelled', 'completed')"
        );

        DB::statement(
            'CREATE UNIQUE INDEX building_service_bookings_idempotency_unique
             ON building_service_bookings (user_id, idempotency_key)
             WHERE idempotency_key IS NOT NULL AND deleted_at IS NULL'
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS building_service_bookings_idempotency_unique');
        DB::statement('DROP INDEX IF EXISTS building_service_bookings_active_slot_unique');

        Schema::table('building_service_bookings', function (Blueprint $table): void {
            $table->dropColumn(['currency', 'idempotency_key']);
        });
    }
};
