<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_workers', function (Blueprint $table) {
            $table->string('verification_status', 20)->default('pending')->index();
            $table->timestamp('verified_at')->nullable();
            $table->uuid('verified_by')->nullable();
            $table->text('verification_note')->nullable();
            $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();
        });

        DB::table('service_workers')->update([
            'verification_status' => 'approved',
            'verified_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('service_workers', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropIndex(['verification_status']);
            $table->dropColumn(['verification_status', 'verified_at', 'verified_by', 'verification_note']);
        });
    }
};
