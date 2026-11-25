<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Privacy-by-default: every new need request enters the private review
 * queue unless a creation path explicitly chooses another visibility.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('need_requests', function (Blueprint $table) {
            $table->string('visibility', 20)->default('review')->change();
        });

        DB::table('need_requests')
            ->whereNull('visibility')
            ->update(['visibility' => 'review']);
    }

    public function down(): void
    {
        Schema::table('need_requests', function (Blueprint $table) {
            $table->string('visibility', 20)->default('public')->change();
        });
    }
};
