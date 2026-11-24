<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_deliveries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('merchant_order_id')->constrained('merchant_orders')->cascadeOnDelete();
            $table->string('carrier')->nullable();
            $table->string('tracking_number')->nullable()->unique();
            $table->string('status')->default('pending'); // pending|assigned|dispatched|in_transit|delivered|failed|returned
            $table->timestamp('estimated_delivery')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('proof_of_delivery_url')->nullable();
            $table->text('failure_reason')->nullable();
            $table->softDeletes();
            $table->timestamps();
            $table->index(['merchant_order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_deliveries');
    }
};
