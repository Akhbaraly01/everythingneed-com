<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Audit fix: an uploaded prescription or a free-text medicine request is an
 * UNVERIFIED request, not an approved prescription. It must start life in
 * `pending_review` and only a pharmacist/admin (pharmacy.prescriptions.manage)
 * may promote it to `active`, which is the state the Rx gate trusts.
 *
 * PostgreSQL stores Laravel enum columns as varchar + CHECK constraint, so
 * the constraint has to be replaced rather than the type altered.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->timestamp('verified_at')->nullable()->after('status');
            $table->uuid('verified_by')->nullable()->after('verified_at');
            $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE prescriptions DROP CONSTRAINT IF EXISTS prescriptions_status_check');
            DB::statement(
                "ALTER TABLE prescriptions ADD CONSTRAINT prescriptions_status_check "
                . "CHECK (status IN ('pending_review', 'active', 'filled', 'expired'))"
            );
        }
    }

    public function down(): void
    {
        // Never silently promote an unreviewed prescription to `active`: that
        // would grant exactly the Rx access this migration is designed to
        // withhold. Park unfinished reviews in `expired` instead.
        DB::table('prescriptions')->where('status', 'pending_review')
            ->update(['status' => 'expired']);

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE prescriptions DROP CONSTRAINT IF EXISTS prescriptions_status_check');
            DB::statement(
                "ALTER TABLE prescriptions ADD CONSTRAINT prescriptions_status_check "
                . "CHECK (status IN ('active', 'filled', 'expired'))"
            );
        }

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropColumn(['verified_by', 'verified_at']);
        });
    }
};
