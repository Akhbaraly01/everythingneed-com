<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_workers', function (Blueprint $table) {
            $table->string('verification_document_path')->nullable();
            $table->string('verification_document_name')->nullable();
            $table->string('verification_document_mime')->nullable();
            $table->unsignedInteger('verification_document_size')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('service_workers', function (Blueprint $table) {
            $table->dropColumn([
                'verification_document_path',
                'verification_document_name',
                'verification_document_mime',
                'verification_document_size',
            ]);
        });
    }
};
