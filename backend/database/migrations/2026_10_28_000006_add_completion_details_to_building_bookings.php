<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('building_service_bookings', function (Blueprint $table) {
            $table->text('completion_note')->nullable()->after('notes');
            $table->timestamp('completed_at')->nullable()->after('completion_note');
        });
    }

    public function down(): void
    {
        Schema::table('building_service_bookings', function (Blueprint $table) {
            $table->dropColumn(['completion_note', 'completed_at']);
        });
    }
};
