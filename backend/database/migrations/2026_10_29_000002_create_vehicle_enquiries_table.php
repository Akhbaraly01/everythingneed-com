<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_enquiries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vehicle_listing_id')->constrained('vehicle_listings')->cascadeOnDelete();
            $table->foreignUuid('customer_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 200);
            $table->string('email', 200);
            $table->string('phone', 50)->nullable();
            $table->string('message', 1000)->nullable();
            $table->string('enquiry_type', 40)->default('general'); // general, price, inspection, purchase
            $table->string('status', 40)->default('new'); // new, contacted, quoted, viewed, purchased, closed
            $table->text('admin_response')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('vehicle_listing_id');
            $table->index('customer_id');
            $table->index('status');
            $table->index('enquiry_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_enquiries');
    }
};
