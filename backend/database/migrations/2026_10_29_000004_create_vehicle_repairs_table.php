<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_repairs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('provider_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('vehicle_make', 80);
            $table->string('vehicle_model', 80);
            $table->unsignedInteger('vehicle_year');
            $table->string('service_type', 80); // oil_change, brake_service, engine_repair, etc.
            $table->string('issue_description', 1000);
            $table->string('location', 200);
            $table->date('preferred_date')->nullable();
            $table->string('preferred_time', 20)->nullable();
            $table->decimal('quoted_price', 12, 2)->nullable();
            $table->string('currency', 3)->default('USD');
            $table->string('status', 40)->default('requested'); // requested, quoted, accepted, in_progress, completed, cancelled
            $table->text('work_authorization_notes')->nullable();
            $table->json('images')->nullable(); // photos/videos of the issue
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('customer_id');
            $table->index('provider_id');
            $table->index('service_type');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_repairs');
    }
};
