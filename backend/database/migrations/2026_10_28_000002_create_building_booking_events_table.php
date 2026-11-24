<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Server-owned audit trail for building bookings. Mirrors the Needs event
 * pattern so the detail page can explain who changed what and when.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('building_booking_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('building_service_booking_id');
            $table->uuid('actor_id')->nullable();
            $table->string('action', 32);
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps(6);
            $table->softDeletes();
            $table->index(['building_service_booking_id', 'created_at']);
            $table->foreign('building_service_booking_id')
                ->references('id')
                ->on('building_service_bookings')
                ->cascadeOnDelete();
            $table->foreign('actor_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('building_booking_events');
    }
};
