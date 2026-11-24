<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('health_service_requests') || Schema::hasColumn('health_service_requests', 'metadata')) {
            return;
        }

        Schema::table('health_service_requests', function (Blueprint $table) {
            $table->json('metadata')->nullable()->after('contact_phone');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('health_service_requests') && Schema::hasColumn('health_service_requests', 'metadata')) {
            Schema::table('health_service_requests', function (Blueprint $table) {
                $table->dropColumn('metadata');
            });
        }
    }
};
