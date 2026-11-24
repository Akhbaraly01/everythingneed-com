<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Transportation fleet + booking hardening.
 *
 * The transportation vertical (passenger transport, moving, delivery,
 * vehicle hire and freight) rides on the existing Rides tables. This
 * migration gives them what the vertical needs and the module lacked:
 *
 * - drivers carry verification, the verticals they serve, a public bio and
 *   their own earnings counters;
 * - vehicles carry their real capacity (seats and payload), an image and
 *   their own moderation state;
 * - a ride/transport booking records which vertical it belongs to, the
 *   vehicle that serves it, the cargo it carries, who cancelled it, whether
 *   it has been paid, and an idempotency key so a retried submission can
 *   never create a second booking.
 *
 * `assigned_vehicle_id` is deliberately NOT called `vehicle_id`: the
 * legacy request payload already uses `vehicle_id` for the *driver* whose
 * car a rider picked, and that contract is covered by tests.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->string('verification_status', 20)->default('pending')->index();
            $table->timestamp('verified_at')->nullable();
            $table->uuid('verified_by')->nullable();
            $table->text('bio')->nullable();
            $table->string('home_city', 120)->nullable();
            // The transport verticals this driver is able to serve.
            $table->json('service_types')->nullable();
            $table->decimal('total_earnings', 12, 2)->default(0);
            $table->integer('completed_transports')->default(0);
            $table->integer('rating_count')->default(0);
            $table->string('verification_document_path', 500)->nullable();
            $table->string('verification_document_name', 255)->nullable();
            $table->string('verification_document_mime', 120)->nullable();
            $table->integer('verification_document_size')->nullable();
            $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('image_url', 500)->nullable();
            $table->integer('capacity_passengers')->default(4);
            $table->decimal('capacity_kg', 10, 2)->default(500);
            $table->boolean('is_active')->default(true)->index();
            $table->string('verification_status', 20)->default('pending')->index();
            $table->json('features')->nullable();
        });

        Schema::table('rides', function (Blueprint $table) {
            // The vehicle that actually serves the booking.
            $table->uuid('assigned_vehicle_id')->nullable();
            // The transport vertical this booking belongs to (a needs
            // category slug) and the category row itself.
            $table->string('service_type', 50)->nullable()->index();
            $table->uuid('category_id')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('cargo_weight_kg', 10, 2)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->string('payment_status', 20)->default('unpaid')->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancelled_by', 30)->nullable();
            $table->date('scheduled_date')->nullable();
            $table->foreign('assigned_vehicle_id')->references('id')->on('vehicles')->nullOnDelete();
            $table->foreign('category_id')->references('id')->on('need_categories')->nullOnDelete();
        });

        // The quote state: a scheduled, cargo or freight booking is priced
        // by the provider before it is accepted. Laravel writes the enum as
        // a check constraint on Postgres, so the constraint is replaced
        // rather than a native enum type being altered.
        DB::statement('ALTER TABLE rides DROP CONSTRAINT IF EXISTS rides_status_check');
        DB::statement(
            "ALTER TABLE rides ADD CONSTRAINT rides_status_check CHECK (status in "
            . "('requested', 'quoted', 'accepted', 'in_progress', 'completed', 'cancelled'))"
        );
    }

    public function down(): void
    {
        // Rows in the quote state cannot be represented by the old
        // constraint, so they are settled back to `requested` rather than
        // pinned to a fake final state.
        DB::table('rides')->where('status', 'quoted')->update(['status' => 'requested']);

        Schema::table('rides', function (Blueprint $table) {
            $table->dropForeign(['assigned_vehicle_id']);
            $table->dropForeign(['category_id']);
            $table->dropColumn([
                'assigned_vehicle_id', 'service_type', 'category_id', 'notes',
                'cargo_weight_kg', 'quantity', 'idempotency_key', 'payment_status',
                'cancelled_at', 'cancelled_by', 'scheduled_date',
            ]);
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn([
                'image_url', 'capacity_passengers', 'capacity_kg',
                'is_active', 'verification_status', 'features',
            ]);
        });

        Schema::table('drivers', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropColumn([
                'verification_status', 'verified_at', 'verified_by', 'bio',
                'home_city', 'service_types', 'total_earnings', 'completed_transports',
                'rating_count', 'verification_document_path', 'verification_document_name',
                'verification_document_mime', 'verification_document_size',
            ]);
        });

        DB::statement('ALTER TABLE rides DROP CONSTRAINT IF EXISTS rides_status_check');
        DB::statement(
            "ALTER TABLE rides ADD CONSTRAINT rides_status_check CHECK (status in "
            . "('requested', 'accepted', 'in_progress', 'completed', 'cancelled'))"
        );
    }
};
