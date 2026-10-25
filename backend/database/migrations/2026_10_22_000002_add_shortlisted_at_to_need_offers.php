<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TODO 12/18 shortlisting: requesters can mark competing pending offers for
 * closer comparison without accepting or rejecting them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('need_offers', function (Blueprint $table) {
            $table->timestamp('shortlisted_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('need_offers', function (Blueprint $table) {
            $table->dropColumn('shortlisted_at');
        });
    }
};
