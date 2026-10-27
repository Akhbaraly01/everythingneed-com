<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_definitions', function (Blueprint $table) {
            $table->string('video_url', 500)->nullable()->after('image_url');
            $table->index('video_url');
        });
    }

    public function down(): void
    {
        Schema::table('service_definitions', function (Blueprint $table) {
            $table->dropIndex(['video_url']);
            $table->dropColumn('video_url');
        });
    }
};
