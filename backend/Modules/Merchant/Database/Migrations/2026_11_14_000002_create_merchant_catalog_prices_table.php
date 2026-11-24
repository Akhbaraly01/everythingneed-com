<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_catalog_prices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('merchant_group')->index();
            $table->unsignedInteger('min_quantity')->default(1);
            $table->decimal('price', 12, 2);
            $table->date('effective_from')->useCurrent();
            $table->date('effective_to')->nullable();
            $table->softDeletes();
            $table->timestamps();
            $table->index(['product_id', 'merchant_group']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_catalog_prices');
    }
};
