<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_bookings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->uuid('equipment_id')->index();
            $table->date('rental_start_date');
            $table->date('rental_end_date');
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price_per_day', 12, 2);
            $table->decimal('deposit_per_unit', 12, 2)->default(0);
            $table->decimal('total_price', 12, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('status', 20)->default('pending')->index();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('equipment_id')->references('id')->on('equipment_rentals')->cascadeOnDelete();

            $table->index(['equipment_id', 'rental_start_date', 'rental_end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_bookings');
    }
};
