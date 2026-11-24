<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_rentals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('category')->index();
            $table->text('description')->nullable();
            $table->decimal('price_per_day', 12, 2);
            $table->decimal('deposit', 12, 2)->default(0);
            $table->integer('stock_quantity')->default(1);
            $table->boolean('is_available')->default(true);
            $table->string('status', 20)->default('active')->index();
            $table->string('image_url')->nullable();
            $table->json('specifications')->nullable();
            $table->json('attributes')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_rentals');
    }
};
