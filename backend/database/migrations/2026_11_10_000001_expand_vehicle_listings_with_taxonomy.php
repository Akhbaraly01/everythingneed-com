<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Add taxonomy + listing-detail columns to vehicle_listings
        Schema::table('vehicle_listings', function (Blueprint $table) {
            $table->string('vehicle_type', 60)->nullable()->after('condition')
                ->comment('car, truck, motorcycle, tricycle, tractor, bus, heavy_machinery, trailer, van, suv');
            $table->string('body_type', 60)->nullable()->after('vehicle_type')
                ->comment('sedan, hatchback, pickup, van, bus, scooter, cruiser, etc.');
            $table->string('color', 60)->nullable()->after('body_type');
            $table->string('trim', 80)->nullable()->after('color');
            $table->unsignedSmallInteger('seating_capacity')->nullable()->after('engine_cc');
            $table->decimal('load_capacity_kg', 10, 2)->nullable()->after('seating_capacity')
                ->comment('Payload capacity in kg for trucks/vans');
            $table->boolean('is_negotiable')->default(false)->after('price');
            $table->string('warranty_info', 200)->nullable()->after('is_negotiable');
            $table->text('service_history')->nullable()->after('warranty_info');
            $table->string('vehicle_type_id', 36)->nullable()->after('service_history')
                ->comment('FK to vehicle_types taxonomy table');

            $table->index('vehicle_type');
            $table->index('body_type');
            $table->index('color');
        });

        // 2) Create vehicle_types taxonomy table (admin-configurable, hierarchical)
        Schema::create('vehicle_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 80);
            $table->string('slug', 80)->unique();
            $table->string('code', 40)->unique()
                ->comment('Short code: car, truck, motorcycle, etc.');
            // The self-referencing FK is added in a separate ALTER below:
            // PostgreSQL has not yet committed the primary key while the
            // CREATE TABLE statement is still being assembled.
            $table->uuid('parent_id')->nullable();
            $table->string('icon', 100)->nullable();
            $table->text('description')->nullable();
            $table->json('default_attributes')->nullable()
                ->comment('Default form attributes for this vehicle type');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('parent_id');
            $table->index('slug');
            $table->index('code');
            $table->index('is_active');
        });

        Schema::table('vehicle_types', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('vehicle_types')->nullOnDelete();
        });

        // 3) Create vehicle_spare_parts table
        Schema::create('vehicle_spare_parts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->string('part_number', 80)->nullable();
            $table->string('category', 80)->nullable()
                ->comment('engine, brakes, suspension, electrical, body, tyres, etc.');
            $table->string('condition', 40)->default('new')
                ->comment('new, used, refurbished');
            $table->json('compatible_makes')->nullable()
                ->comment('Array of vehicle makes this part fits');
            $table->json('compatible_models')->nullable()
                ->comment('Array of vehicle models this part fits');
            $table->string('compatible_years', 100)->nullable()
                ->comment('Year range: 2015-2022 or comma-separated');
            $table->json('compatible_vehicle_types')->nullable()
                ->comment('Array of vehicle type codes');
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->decimal('price', 10, 2);
            $table->string('currency', 3)->default('USD');
            $table->text('description')->nullable();
            $table->string('image_url', 500)->nullable();
            $table->json('images')->nullable();
            $table->json('specifications')->nullable();
            $table->string('brand', 80)->nullable()
                ->comment('Part manufacturer brand');
            $table->boolean('is_active')->default(true);
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('vendor_id');
            $table->index('category');
            $table->index('condition');
            $table->index('brand');
            $table->index('is_active');
            $table->index('slug');
        });

        // 4) Add repair enhancement columns to vehicle_repairs
        Schema::table('vehicle_repairs', function (Blueprint $table) {
            $table->string('service_location_type', 20)->default('workshop')->after('location')
                ->comment('mobile, workshop, towing');
            $table->string('service_coverage_area', 200)->nullable()->after('service_location_type');
            $table->uuid('assigned_provider_id')->nullable()->after('service_coverage_area')
                ->comment('FK to users table - the provider assigned to this repair');
            $table->timestamp('quote_accepted_at')->nullable()->after('quoted_price');
            $table->timestamp('provider_assigned_at')->nullable()->after('quote_accepted_at');
            $table->text('provider_notes')->nullable()->after('work_authorization_notes')
                ->comment('Notes from the provider during/after service');
            $table->decimal('estimated_duration_hours', 5, 2)->nullable()->after('provider_notes');

            $table->foreign('assigned_provider_id')->references('id')->on('users')
                ->nullOnDelete();
            $table->index('service_location_type');
            $table->index('assigned_provider_id');
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_repairs', function (Blueprint $table) {
            $table->dropForeign(['assigned_provider_id']);
            $table->dropIndex(['service_location_type']);
            $table->dropIndex(['assigned_provider_id']);
            $table->dropColumn([
                'service_location_type',
                'service_coverage_area',
                'assigned_provider_id',
                'quote_accepted_at',
                'provider_assigned_at',
                'provider_notes',
                'estimated_duration_hours',
            ]);
        });

        Schema::dropIfExists('vehicle_spare_parts');

        Schema::table('vehicle_listings', function (Blueprint $table) {
            $table->dropIndex(['vehicle_type']);
            $table->dropIndex(['body_type']);
            $table->dropIndex(['color']);
            $table->dropColumn([
                'vehicle_type',
                'body_type',
                'color',
                'trim',
                'seating_capacity',
                'load_capacity_kg',
                'is_negotiable',
                'warranty_info',
                'service_history',
                'vehicle_type_id',
            ]);
        });

        Schema::dropIfExists('vehicle_types');
    }
};
