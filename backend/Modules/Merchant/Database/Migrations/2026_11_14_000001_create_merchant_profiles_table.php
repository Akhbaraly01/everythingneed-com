<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('business_name');
            $table->string('business_type'); // wholesaler|retailer|reseller|distributor|institution|supplier|manufacturer
            $table->string('verification_status')->default('pending'); // pending|verified|suspended|rejected
            $table->string('pricing_group')->nullable(); // wholesale pricing group
            $table->string('tax_id')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('website')->nullable();
            $table->json('address')->nullable(); // business address for fulfillment rules
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();
            $table->unique('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_profiles');
    }
};
