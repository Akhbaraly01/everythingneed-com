<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * App\Models\Model (the base class every domain entity extends) applies the
 * SoftDeletes global scope. A model backed by a table without `deleted_at`
 * therefore fails every read with "column deleted_at does not exist".
 *
 * The flight-services schema was created with softDeletes() on the two
 * aggregate roots only. This additive, idempotent migration brings the rest
 * of the tables in line with the rest of the codebase. It is safe on fresh
 * installs (no-op) as well as on databases where 000003 already ran.
 */
return new class extends Migration
{
    private const TABLES = [
        'airports',
        'airlines',
        'flight_fares',
        'flight_seats',
        'flight_ancillaries',
        'flight_price_history',
        'flight_order_segments',
        'flight_passengers',
        'flight_order_ancillaries',
        'flight_status_updates',
        'flight_loyalty_accounts',
        'flight_loyalty_transactions',
        'flight_waitlists',
        'flight_refunds',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'deleted_at')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->softDeletes();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'deleted_at')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('deleted_at');
            });
        }
    }
};
