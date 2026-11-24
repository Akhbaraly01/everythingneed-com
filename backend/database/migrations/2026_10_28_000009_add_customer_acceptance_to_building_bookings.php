<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('building_service_bookings', function (Blueprint $table) {
            $table->timestamp('customer_accepted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('building_service_bookings', function (Blueprint $table) {
            $table->dropColumn('customer_accepted_at');
        });
    }
};
