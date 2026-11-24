<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add results columns to lab_bookings so completed tests can carry
 * the lab's findings — a URL to the results document, a text summary,
 * and the timestamp when results were published.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_bookings', function (Blueprint $table) {
            $table->string('results_url')->nullable()->after('notes');
            $table->text('results_summary')->nullable()->after('results_url');
            $table->timestamp('results_published_at')->nullable()->after('results_summary');
        });
    }

    public function down(): void
    {
        Schema::table('lab_bookings', function (Blueprint $table) {
            $table->dropColumn(['results_url', 'results_summary', 'results_published_at']);
        });
    }
};
