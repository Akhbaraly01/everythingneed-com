<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Address-only transport quote requests (the Custom Transport Request page):
 * the rider gives pickup/drop-off addresses but no coordinates, because our
 * team finds the provider and quotes the price manually. Coordinates become
 * nullable and the request details the quote needs are persisted instead of
 * being dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            $table->decimal('pickup_lat', 10, 7)->nullable()->change();
            $table->decimal('pickup_lng', 10, 7)->nullable()->change();
            $table->decimal('dropoff_lat', 10, 7)->nullable()->change();
            $table->decimal('dropoff_lng', 10, 7)->nullable()->change();
            $table->text('description')->nullable()->after('dropoff_address');
            $table->string('vehicle_type', 50)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        // NOT NULL requires a value: quote rows have no coordinates, so they
        // are removed rather than pinned to a fake 0,0 location. Every other
        // ride (the geocoded bookings) keeps its real coordinates.
        DB::table('rides')
            ->whereNull('pickup_lat')
            ->orWhereNull('pickup_lng')
            ->orWhereNull('dropoff_lat')
            ->orWhereNull('dropoff_lng')
            ->delete();

        Schema::table('rides', function (Blueprint $table) {
            $table->decimal('pickup_lat', 10, 7)->nullable(false)->change();
            $table->decimal('pickup_lng', 10, 7)->nullable(false)->change();
            $table->decimal('dropoff_lat', 10, 7)->nullable(false)->change();
            $table->decimal('dropoff_lng', 10, 7)->nullable(false)->change();
            $table->dropColumn(['description', 'vehicle_type']);
        });
    }
};
