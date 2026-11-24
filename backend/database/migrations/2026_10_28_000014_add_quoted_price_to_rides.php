<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The price a provider quotes for a transport booking.
 *
 * The platform price computed at booking time stays in `fare`; a provider
 * counter-quote is kept separately in `quoted_price` so the customer can
 * compare the two before accepting. Accepting the quote copies it into
 * `fare` - the customer never gets to type a price of their own.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            $table->decimal('quoted_price', 12, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            $table->dropColumn('quoted_price');
        });
    }
};
