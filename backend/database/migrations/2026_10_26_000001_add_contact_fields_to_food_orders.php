<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Food orders accepted a delivery phone and order notes, but the table had
 * no columns for them, so every value was silently dropped on create.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('food_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('food_orders', 'phone')) {
                $table->string('phone', 50)->nullable()->after('delivery_address');
            }

            if (! Schema::hasColumn('food_orders', 'notes')) {
                $table->string('notes', 1000)->nullable()->after('phone');
            }
        });
    }

    public function down(): void
    {
        Schema::table('food_orders', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['phone', 'notes'],
                fn (string $column) => Schema::hasColumn('food_orders', $column)
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
