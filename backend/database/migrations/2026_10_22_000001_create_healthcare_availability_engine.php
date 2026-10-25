<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Healthcare availability and booking engine.
 *
 * - Providers publish recurring working periods (with breaks, slot length,
 *   buffer and capacity) plus date-specific exceptions (leave, extra clinics).
 * - Confirmed appointments gain explicit start/end instants so PostgreSQL can
 *   enforce non-overlap for exclusive (capacity 1) provider time.
 *
 * The partial unique index from 2026_09_28 is kept for capacity-1 bookings and
 * recreated with a slot_capacity guard so group appointments remain possible
 * while the service-level lock enforces their capacity.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('doctor_availability_rules')) {
            Schema::create('doctor_availability_rules', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('doctor_id');
                $table->unsignedSmallInteger('day_of_week');
                $table->time('start_time');
                $table->time('end_time');
                $table->time('break_start')->nullable();
                $table->time('break_end')->nullable();
                $table->unsignedSmallInteger('slot_duration_minutes')->default(30);
                $table->unsignedSmallInteger('buffer_minutes')->default(0);
                $table->unsignedSmallInteger('capacity')->default(1);
                $table->string('consultation_type', 20)->default('in_person');
                $table->string('timezone', 64)->default('UTC');
                $table->date('effective_from')->nullable();
                $table->date('effective_until')->nullable();
                $table->boolean('is_active')->default(true);
                $table->string('label')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('doctor_id')->references('id')->on('doctors')->cascadeOnDelete();
                $table->index(['doctor_id', 'day_of_week'], 'healthcare_availability_rules_doctor_day_idx');
                $table->index(['doctor_id', 'is_active'], 'healthcare_availability_rules_doctor_active_idx');
            });
        }

        if (!Schema::hasTable('doctor_availability_exceptions')) {
            Schema::create('doctor_availability_exceptions', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('doctor_id');
                $table->date('date');
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->string('type', 20)->default('unavailable'); // unavailable|extra_session
                $table->unsignedSmallInteger('slot_duration_minutes')->nullable();
                $table->unsignedSmallInteger('buffer_minutes')->nullable();
                $table->unsignedSmallInteger('capacity')->nullable();
                $table->string('consultation_type', 20)->nullable();
                $table->string('timezone', 64)->nullable();
                $table->string('reason')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('doctor_id')->references('id')->on('doctors')->cascadeOnDelete();
                $table->index(['doctor_id', 'date'], 'healthcare_availability_exceptions_doctor_date_idx');
            });
        }

        Schema::table('health_tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('health_tickets', 'appointment_end_time')) {
                $table->time('appointment_end_time')->nullable()->after('appointment_time');
            }
            if (!Schema::hasColumn('health_tickets', 'appointment_timezone')) {
                $table->string('appointment_timezone', 64)->nullable()->after('appointment_end_time');
            }
            if (!Schema::hasColumn('health_tickets', 'appointment_start_at')) {
                $table->timestampTz('appointment_start_at')->nullable()->after('appointment_timezone');
            }
            if (!Schema::hasColumn('health_tickets', 'appointment_end_at')) {
                $table->timestampTz('appointment_end_at')->nullable()->after('appointment_start_at');
            }
            if (!Schema::hasColumn('health_tickets', 'slot_capacity')) {
                $table->unsignedSmallInteger('slot_capacity')->default(1)->after('appointment_end_at');
            }
        });

        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        DB::statement('DROP INDEX IF EXISTS health_tickets_doctor_slot_unique');

        // A rollback of this migration dropped slot_capacity, collapsing
        // every row back to the default of 1. Rows that still share one
        // (doctor, date, time) slot were necessarily a capacity > 1 group
        // - the legacy unique index could never have allowed anything
        // else - so restore their capacity before the unique index (which
        // only guards capacity = 1 slots) is rebuilt.
        DB::statement(
            "UPDATE health_tickets AS target
                SET slot_capacity = group_size.members
               FROM (
                    SELECT doctor_id, appointment_date, appointment_time, COUNT(*)::int AS members
                      FROM health_tickets
                     WHERE doctor_id IS NOT NULL
                       AND appointment_date IS NOT NULL
                       AND appointment_time IS NOT NULL
                       AND status NOT IN ('cancelled', 'completed')
                     GROUP BY doctor_id, appointment_date, appointment_time
                    HAVING COUNT(*) > 1
               ) AS group_size
              WHERE target.doctor_id = group_size.doctor_id
                AND target.appointment_date = group_size.appointment_date
                AND target.appointment_time = group_size.appointment_time
                AND target.status NOT IN ('cancelled', 'completed')
                AND target.slot_capacity = 1"
        );

        DB::statement(
            "CREATE UNIQUE INDEX health_tickets_doctor_slot_unique
             ON health_tickets (doctor_id, appointment_date, appointment_time)
             WHERE doctor_id IS NOT NULL
               AND appointment_date IS NOT NULL
               AND appointment_time IS NOT NULL
               AND slot_capacity = 1
               AND status NOT IN ('cancelled', 'completed')"
        );

        $constraintExists = DB::selectOne(
            "SELECT 1 FROM pg_constraint WHERE conname = 'health_tickets_doctor_time_excl'"
        );

        if (!$constraintExists) {
            DB::statement(
                "ALTER TABLE health_tickets
                 ADD CONSTRAINT health_tickets_doctor_time_excl
                 EXCLUDE USING gist (
                    doctor_id WITH =,
                    tstzrange(appointment_start_at, appointment_end_at, '[)') WITH &&
                 )
                 WHERE (
                    doctor_id IS NOT NULL
                    AND appointment_start_at IS NOT NULL
                    AND appointment_end_at IS NOT NULL
                    AND slot_capacity = 1
                    AND status NOT IN ('cancelled', 'completed')
                 )"
            );
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE health_tickets DROP CONSTRAINT IF EXISTS health_tickets_doctor_time_excl');
            DB::statement('DROP INDEX IF EXISTS health_tickets_doctor_slot_unique');

            // The legacy index was unconditional (doctor, date, time), but
            // this engine legitimately allows capacity > 1 group bookings to
            // share one slot. Recreating the legacy unique index would fail
            // on such rows and abort the rollback, so only restore the
            // unique form when the data still allows it; otherwise fall
            // back to a non-unique index so the rollback always completes.
            $hasOverlappingBookings = DB::table('health_tickets')
                ->select('doctor_id')
                ->whereNotNull('doctor_id')
                ->whereNotNull('appointment_date')
                ->whereNotNull('appointment_time')
                ->whereNotIn('status', ['cancelled', 'completed'])
                ->groupBy('doctor_id', 'appointment_date', 'appointment_time')
                ->havingRaw('COUNT(*) > 1')
                ->exists();

            if ($hasOverlappingBookings) {
                DB::statement(
                    "CREATE INDEX IF NOT EXISTS health_tickets_doctor_slot_unique
                     ON health_tickets (doctor_id, appointment_date, appointment_time)
                     WHERE doctor_id IS NOT NULL
                       AND appointment_date IS NOT NULL
                       AND appointment_time IS NOT NULL
                       AND status NOT IN ('cancelled', 'completed')"
                );
            } else {
                DB::statement(
                    "CREATE UNIQUE INDEX IF NOT EXISTS health_tickets_doctor_slot_unique
                     ON health_tickets (doctor_id, appointment_date, appointment_time)
                     WHERE doctor_id IS NOT NULL
                       AND appointment_date IS NOT NULL
                       AND appointment_time IS NOT NULL
                       AND status NOT IN ('cancelled', 'completed')"
                );
            }
        }

        Schema::table('health_tickets', function (Blueprint $table) {
            foreach (['slot_capacity', 'appointment_end_at', 'appointment_start_at', 'appointment_timezone', 'appointment_end_time'] as $column) {
                if (Schema::hasColumn('health_tickets', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('doctor_availability_exceptions');
        Schema::dropIfExists('doctor_availability_rules');
    }
};
