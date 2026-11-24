<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_procurement_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference')->unique();
            $table->foreignUuid('user_id')->constrained('users');
            $table->string('status')->default('draft'); // draft|submitted|matched|quoted|ordered|cancelled
            $table->timestamp('required_by')->nullable();
            $table->json('delivery_address')->nullable();
            $table->decimal('budget', 12, 2)->nullable();
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();
            $table->index(['user_id', 'status']);
            $table->index('reference');
        });

        Schema::create('merchant_item_matches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('procurement_request_id')->constrained('merchant_procurement_requests')->cascadeOnDelete();
            $table->foreignUuid('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignUuid('suggested_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('match_status'); // available|partially_available|requires_confirmation|not_available|alternative
            $table->decimal('match_score', 5, 2)->nullable();
            $table->foreignUuid('supplier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('quoted_price', 12, 2)->nullable();
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();
            $table->index('procurement_request_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_item_matches');
        Schema::dropIfExists('merchant_procurement_requests');
    }
};
