<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Provider quotes on a transport booking.
 *
 * A booking can collect several quotes before the customer picks one, so
 * the offers live in their own table rather than as a single column on the
 * booking. The booking keeps `quoted_price` as the latest quoted amount for
 * display only - the price that is actually charged is the price of the
 * quote the customer explicitly accepted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_quotes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('ride_id');
            $table->uuid('driver_id');
            $table->decimal('price', 12, 2);
            $table->string('currency', 3)->default('USD');
            $table->text('note')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
            $table->index(['ride_id', 'status']);
            $table->unique(['ride_id', 'driver_id']);
            $table->foreign('ride_id')->references('id')->on('rides')->cascadeOnDelete();
            $table->foreign('driver_id')->references('id')->on('drivers')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_quotes');
    }
};
