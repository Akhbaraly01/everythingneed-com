<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_inspections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vehicle_listing_id')->constrained('vehicle_listings')->cascadeOnDelete();
            $table->foreignUuid('customer_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 200);
            $table->string('email', 200);
            $table->string('phone', 50)->nullable();
            $table->date('preferred_date');
            $table->string('preferred_time', 20)->nullable();
            $table->string('location', 200)->nullable();
            $table->string('status', 40)->default('requested'); // requested, confirmed, completed, cancelled
            $table->text('notes')->nullable();
            $table->text('inspection_report')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('vehicle_listing_id');
            $table->index('customer_id');
            $table->index('status');
            $table->index('preferred_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_inspections');
    }
};
