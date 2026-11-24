<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_workers', function (Blueprint $table) {
            $table->json('availability_days')->nullable();
            $table->string('availability_start', 5)->nullable();
            $table->string('availability_end', 5)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('service_workers', function (Blueprint $table) {
            $table->dropColumn(['availability_days', 'availability_start', 'availability_end']);
        });
    }
};
