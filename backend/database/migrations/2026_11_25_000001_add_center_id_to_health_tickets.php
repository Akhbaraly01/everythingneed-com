<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('health_tickets', function (Blueprint $table) {
            $table->uuid('center_id')->nullable()->after('doctor_id');
            $table->foreign('center_id')->references('id')->on('healthcare_centers')->nullOnDelete();
            $table->index('center_id');
        });
    }

    public function down(): void
    {
        Schema::table('health_tickets', function (Blueprint $table) {
            $table->dropForeign(['center_id']);
            $table->dropIndex(['center_id']);
            $table->dropColumn('center_id');
        });
    }
};
