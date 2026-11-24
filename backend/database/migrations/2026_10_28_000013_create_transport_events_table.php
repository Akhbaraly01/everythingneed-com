<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Server-owned audit trail for transportation bookings.
 *
 * Mirrors the building booking event pattern so the tracking page can
 * explain who changed what and when, and so an admin can audit a transport
 * booking after the fact.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // The transport booking is a ride row: the transportation
            // vertical reuses the rides table instead of duplicating it.
            $table->uuid('ride_id');
            $table->uuid('actor_id')->nullable();
            $table->string('action', 32);
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps(6);
            $table->softDeletes();
            $table->index(['ride_id', 'created_at']);
            $table->foreign('ride_id')->references('id')->on('rides')->cascadeOnDelete();
            $table->foreign('actor_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_events');
    }
};
