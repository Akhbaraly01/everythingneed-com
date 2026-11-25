<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * One live application per (job, applicant). Soft-deleted applications
     * are excluded so a retracted application can be replaced cleanly.
     */
    public function up(): void
    {
        DB::statement(
            'CREATE UNIQUE INDEX job_applications_job_post_user_active_idx '
            .'ON job_applications (job_post_id, user_id) WHERE deleted_at IS NULL'
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS job_applications_job_post_user_active_idx');
    }
};
