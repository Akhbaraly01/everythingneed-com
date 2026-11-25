<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The geo seeder records dataset provenance for countries and states; the
 * cities migration omitted the same column, causing a clean seed to fail.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('geo_cities', function (Blueprint $table) {
            if (! Schema::hasColumn('geo_cities', 'attribution')) {
                $table->string('attribution')->nullable()->after('longitude');
            }
        });
    }

    public function down(): void
    {
        Schema::table('geo_cities', function (Blueprint $table) {
            if (Schema::hasColumn('geo_cities', 'attribution')) {
                $table->dropColumn('attribution');
            }
        });
    }
};
