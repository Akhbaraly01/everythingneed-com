<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec §8.2: Add admin approval workflow columns to need_requests.
 * All customer requests must enter a private administrative review workflow
 * before becoming publicly visible. The administrator determines whether the
 * request should be rejected, require clarification, be edited for clarity,
 * be handled privately, be published as an approved public marketplace request,
 * or be handled through an invitation/sourcing workflow.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('need_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('need_requests', 'approved_by')) {
                $table->uuid('approved_by')->nullable()
                    ->after('deleted_at');
                $table->foreign('approved_by')
                    ->references('id')->on('users')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('need_requests', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()
                    ->after('approved_by');
            }
            if (! Schema::hasColumn('need_requests', 'approval_notes')) {
                $table->text('approval_notes')->nullable()
                    ->after('approved_at');
            }
            if (! Schema::hasColumn('need_requests', 'original_title')) {
                $table->string('original_title', 255)->nullable()
                    ->after('approval_notes');
            }
            if (! Schema::hasColumn('need_requests', 'original_description')) {
                $table->text('original_description')->nullable()
                    ->after('original_title');
            }
        });
    }

    public function down(): void
    {
        Schema::table('need_requests', function (Blueprint $table) {
            if (Schema::hasColumn('need_requests', 'approved_by')) {
                $table->dropForeign(['approved_by']);
                $table->dropColumn('approved_by');
            }
            if (Schema::hasColumn('need_requests', 'approved_at')) {
                $table->dropColumn('approved_at');
            }
            if (Schema::hasColumn('need_requests', 'approval_notes')) {
                $table->dropColumn('approval_notes');
            }
            if (Schema::hasColumn('need_requests', 'original_title')) {
                $table->dropColumn('original_title');
            }
            if (Schema::hasColumn('need_requests', 'original_description')) {
                $table->dropColumn('original_description');
            }
        });
    }
};
