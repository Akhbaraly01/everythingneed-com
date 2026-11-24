<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the service-tier column to rides/transport bookings so the chosen
     * pricing tier (economy/standard/fast/drop/premium) is persisted and
     * shown back to the customer.
     */
    public function up(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            if (! Schema::hasColumn('rides', 'tier')) {
                $table->string('tier')->default('economy')->after('service_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            if (Schema::hasColumn('rides', 'tier')) {
                $table->dropColumn('tier');
            }
        });
    }
};
