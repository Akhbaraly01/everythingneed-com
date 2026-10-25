<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Speeds up the Needs `LIKE %term%` searches (workspace searches, offer
 * discovery, provider directory) with PostgreSQL trigram GIN indexes.
 * PostgreSQL-only: other drivers simply no-op, and down() is symmetric.
 */
return new class extends Migration
{
    private const INDEXES = [
        'need_requests_title_trgm' => ['need_requests', 'title'],
        'need_requests_description_trgm' => ['need_requests', 'description'],
        'need_items_name_trgm' => ['need_items', 'name'],
        'need_items_description_trgm' => ['need_items', 'description'],
        'need_provider_profiles_display_name_trgm' => ['need_provider_profiles', 'display_name'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        foreach (self::INDEXES as $index => [$table, $column]) {
            DB::statement(sprintf(
                'CREATE INDEX IF NOT EXISTS %s ON %s USING gin (%s gin_trgm_ops)',
                $index,
                $table,
                $column,
            ));
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (array_keys(self::INDEXES) as $index) {
            DB::statement("DROP INDEX IF EXISTS {$index}");
        }
    }
};
