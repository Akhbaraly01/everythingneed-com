<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->uuid('building_service_booking_id')->nullable()->after('reviewable_id');
            $table->foreign('building_service_booking_id')
                ->references('id')
                ->on('building_service_bookings')
                ->nullOnDelete();
        });

        DB::statement(
            'CREATE UNIQUE INDEX reviews_user_building_booking_unique
             ON reviews (user_id, building_service_booking_id)
             WHERE building_service_booking_id IS NOT NULL AND deleted_at IS NULL'
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS reviews_user_building_booking_unique');

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropForeign(['building_service_booking_id']);
            $table->dropColumn('building_service_booking_id');
        });
    }
};
