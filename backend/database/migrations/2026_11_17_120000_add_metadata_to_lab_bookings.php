<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Location metadata (country / state / city / address) for the booking
     * forms. Patients pick the country, state, and city from cascading
     * selects and type only the exact address or landmark.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('lab_bookings', 'metadata')) {
            Schema::table('lab_bookings', function (Blueprint $table) {
                $table->json('metadata')->nullable()->after('notes');
            });
        }

        if (! Schema::hasColumn('health_tickets', 'metadata')) {
            Schema::table('health_tickets', function (Blueprint $table) {
                $table->json('metadata')->nullable()->after('home_address');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('health_tickets', 'metadata')) {
            Schema::table('health_tickets', function (Blueprint $table) {
                $table->dropColumn('metadata');
            });
        }

        if (Schema::hasColumn('lab_bookings', 'metadata')) {
            Schema::table('lab_bookings', function (Blueprint $table) {
                $table->dropColumn('metadata');
            });
        }
    }
};
