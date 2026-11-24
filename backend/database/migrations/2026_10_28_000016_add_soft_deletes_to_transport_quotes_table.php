<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Soft-delete support for provider quotes.
 *
 * The shared model base uses SoftDeletes, so every table an entity writes to
 * needs the `deleted_at` column. A quote is normally withdrawn by moving its
 * status rather than by deleting it, but the column has to exist for the
 * model to work at all.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('transport_quotes', 'deleted_at')) {
            Schema::table('transport_quotes', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('transport_quotes', 'deleted_at')) {
            Schema::table('transport_quotes', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
