<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_listings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('slug', 200)->unique();
            $table->string('make', 80);
            $table->string('model', 80);
            $table->unsignedInteger('year');
            $table->string('condition', 40); // new, used, certified_pre_owned, salvage
            $table->unsignedInteger('mileage_km')->nullable();
            $table->string('fuel_type', 40)->nullable(); // petrol, diesel, electric, hybrid, cng
            $table->string('transmission', 40)->nullable(); // manual, automatic, cvt
            $table->string('engine_cc', 20)->nullable();
            $table->string('registration_status', 40)->nullable(); // registered, not_registered, expired
            $table->string('vin', 50)->nullable()->unique();
            $table->string('location', 200);
            $table->decimal('price', 12, 2);
            $table->string('currency', 3)->default('USD');
            $table->text('description')->nullable();
            $table->string('image_url', 500)->nullable();
            $table->json('images')->nullable();
            $table->string('video_url', 500)->nullable();
            $table->json('specifications')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_sold')->default(false);
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('vendor_id');
            $table->index('make');
            $table->index('model');
            $table->index('year');
            $table->index('condition');
            $table->index('is_active');
            $table->index('is_sold');
            $table->index('slug');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
