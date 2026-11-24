<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Repairs the legacy "Freight Services" taxonomy that the live database was
 * seeded with, turning it into the modern "Flight Services" vertical.
 *
 * Why a data migration instead of a seeder edit: the *code* already says
 * `flight-services` (TransportationTaxonomyBridgeSeeder, ServiceCategorySeeder,
 * PlaceholderImageSeeder). Only databases created by the older seeder still
 * carry `freight-services`. Editing code alone cannot fix them, and re-seeding
 * would create a duplicate alongside the stale row. This migration converges
 * both worlds onto one canonical `flight-services` category.
 *
 * Idempotent and collision-safe: on a fresh database nothing matches and the
 * migration is a no-op; if both slugs somehow exist, the stale row is merged
 * into the canonical one instead of violating the unique slug constraint.
 */
return new class extends Migration
{
    private const STALE_SLUG = 'freight-services';
    private const CANONICAL_SLUG = 'flight-services';

    /** Full dynamic Request-Your-Need form for the Flight Services vertical. */
    private const FLIGHT_FORM_SCHEMA = [
        ['key' => 'trip_type', 'label' => 'Trip type', 'type' => 'select', 'required' => true, 'options' => ['One-way', 'Return', 'Multi-city', 'Open-jaw', 'Round-the-world']],
        ['key' => 'origin_airport', 'label' => 'Origin city or airport code', 'type' => 'text', 'required' => true],
        ['key' => 'destination_airport', 'label' => 'Destination city or airport code', 'type' => 'text', 'required' => true],
        ['key' => 'departure_date', 'label' => 'Departure date', 'type' => 'date', 'required' => true],
        ['key' => 'return_date', 'label' => 'Return date', 'type' => 'date', 'required' => false],
        ['key' => 'date_flexibility_days', 'label' => 'Date flexibility (± days)', 'type' => 'number', 'required' => false],
        ['key' => 'adults', 'label' => 'Adults', 'type' => 'number', 'required' => true],
        ['key' => 'children', 'label' => 'Children (2–11)', 'type' => 'number', 'required' => false],
        ['key' => 'infants', 'label' => 'Infants (under 2)', 'type' => 'number', 'required' => false],
        ['key' => 'cabin_class', 'label' => 'Cabin class', 'type' => 'select', 'required' => true, 'options' => ['Economy', 'Premium Economy', 'Business', 'First']],
        ['key' => 'fare_preference', 'label' => 'Fare preference', 'type' => 'select', 'required' => false, 'options' => ['Lowest price', 'Refundable', 'Flexible changes', 'Baggage included', 'Fastest route']],
        ['key' => 'stops', 'label' => 'Stops', 'type' => 'select', 'required' => false, 'options' => ['Non-stop only', 'Up to 1 stop', 'Any']],
        ['key' => 'nearby_airports_ok', 'label' => 'Include nearby airports?', 'type' => 'boolean', 'required' => false],
        ['key' => 'baggage_kg', 'label' => 'Checked baggage needed (kg)', 'type' => 'number', 'required' => false],
        ['key' => 'seat_preference', 'label' => 'Seat preference', 'type' => 'select', 'required' => false, 'options' => ['Window', 'Aisle', 'Extra legroom', 'Together', 'No preference']],
        ['key' => 'meal_preference', 'label' => 'Meal / dietary preference', 'type' => 'text', 'required' => false],
        ['key' => 'special_assistance', 'label' => 'Special assistance needed?', 'type' => 'boolean', 'required' => false],
        ['key' => 'loyalty_programme', 'label' => 'Frequent-flyer programme', 'type' => 'text', 'required' => false],
        ['key' => 'budget_per_person', 'label' => 'Budget per person', 'type' => 'number', 'required' => false],
        ['key' => 'additional_notes', 'label' => 'Anything else we should know?', 'type' => 'textarea', 'required' => false],
    ];

    /** Legacy freight demo listings that must not survive under Flight Services. */
    private const STALE_ITEM_SLUGS = [
        'pallet-freight-transport',
        'bulk-haulage-per-trip',
        'refrigerated-freight-transport',
        'construction-material-haulage',
    ];

    /** Legacy freight demo requests (verified to have no offers/bookings/events). */
    private const STALE_REQUEST_NUMBERS = ['NR-TRN-FRT-01', 'NR-TRN-FRT-02'];

    /** Legacy service catalogue rows: old name => modern flight name. */
    private const SERVICE_DEFINITION_RENAMES = [
        'Pallet Freight Transport' => 'Domestic Economy Flight Ticket',
        'Bulk Haulage (Per Trip)' => 'International Business Class Ticket',
        'Refrigerated Freight Transport' => 'First Class Long-Haul Ticket',
        'Pallet Flight Transport' => 'Domestic Economy Flight Ticket',
        'Bulk Haulage (Per Trip) ' => 'International Business Class Ticket',
        'Refrigerated Flight Transport' => 'First Class Long-Haul Ticket',
    ];

    public function up(): void
    {
        $serviceCategoryId = $this->repairServiceCategory();
        $this->repairNeedCategory($serviceCategoryId);
        $this->repairServiceDefinitions();
        $this->removeStaleFreightContent();
    }

    public function down(): void
    {
        // Intentionally irreversible: the old freight taxonomy was a seed bug,
        // not a supported product. Reversing it would reintroduce the defect.
    }

    // ── service_categories ────────────────────────────────────────────────

    private function repairServiceCategory(): ?string
    {
        if (! Schema::hasTable('service_categories')) {
            return null;
        }

        $stale = DB::table('service_categories')->where('slug', self::STALE_SLUG)->first();
        $canonical = DB::table('service_categories')->where('slug', self::CANONICAL_SLUG)->first();

        if (! $stale && $canonical) {
            // Fresh DB: just normalise the canonical row's presentation.
            DB::table('service_categories')->where('id', $canonical->id)->update([
                'name' => 'Flight Services',
                'icon' => 'plane',
                'color' => '#2563EB',
                'is_active' => true,
            ]);

            return $canonical->id;
        }

        if (! $stale) {
            return null;
        }

        if ($canonical && $canonical->id !== $stale->id) {
            // Both exist: fold everything hanging off the stale row into the
            // canonical one, then retire the duplicate.
            $this->repoint('service_definitions', 'category_id', $stale->id, $canonical->id);
            $this->repoint('service_categories', 'parent_id', $stale->id, $canonical->id);
            $this->repoint('need_categories', 'service_category_id', $stale->id, $canonical->id);
            DB::table('service_categories')->where('id', $stale->id)->delete();

            DB::table('service_categories')->where('id', $canonical->id)->update([
                'name' => 'Flight Services',
                'icon' => 'plane',
                'color' => '#2563EB',
                'is_active' => true,
            ]);

            return $canonical->id;
        }

        DB::table('service_categories')->where('id', $stale->id)->update([
            'slug' => self::CANONICAL_SLUG,
            'name' => 'Flight Services',
            'description' => 'Search, book and manage passenger flights worldwide.',
            'icon' => 'plane',
            'color' => '#2563EB',
            'is_active' => true,
        ]);

        return $stale->id;
    }

    // ── need_categories ───────────────────────────────────────────────────

    private function repairNeedCategory(?string $serviceCategoryId): void
    {
        if (! Schema::hasTable('need_categories')) {
            return;
        }

        $stale = DB::table('need_categories')->where('slug', self::STALE_SLUG)->first();
        $canonical = DB::table('need_categories')->where('slug', self::CANONICAL_SLUG)->first();

        $attributes = [
            'slug' => self::CANONICAL_SLUG,
            'name' => 'Flight Services',
            'description' => 'Search live fares, compare airlines, book seats, check in, track flight status and post a custom flight request.',
            'icon' => 'plane',
            'color' => '#2563EB',
            'sort_order' => 24,
            'is_active' => true,
            'form_schema' => json_encode(self::FLIGHT_FORM_SCHEMA),
            'form_schema_version' => 2,
            'requires_verified_provider' => true,
        ];

        if ($serviceCategoryId) {
            $attributes['service_category_id'] = $serviceCategoryId;
        }

        if (! $stale && $canonical) {
            DB::table('need_categories')->where('id', $canonical->id)->update($attributes);

            return;
        }

        if (! $stale) {
            return;
        }

        if ($canonical && $canonical->id !== $stale->id) {
            // Merge the stale subtree into the canonical row, keeping every
            // existing request/item attached rather than orphaning them.
            $this->repoint('need_categories', 'parent_id', $stale->id, $canonical->id);
            $this->repoint('need_items', 'category_id', $stale->id, $canonical->id);
            $this->repoint('need_requests', 'category_id', $stale->id, $canonical->id);
            $this->repoint('rides', 'category_id', $stale->id, $canonical->id);
            DB::table('need_categories')->where('id', $stale->id)->delete();
            DB::table('need_categories')->where('id', $canonical->id)->update($attributes);

            return;
        }

        DB::table('need_categories')->where('id', $stale->id)->update($attributes);
    }

    // ── service_definitions ───────────────────────────────────────────────

    private function repairServiceDefinitions(): void
    {
        if (! Schema::hasTable('service_definitions')) {
            return;
        }

        foreach (self::SERVICE_DEFINITION_RENAMES as $old => $new) {
            $exists = DB::table('service_definitions')->where('name', $new)->exists();
            $rows = DB::table('service_definitions')->where('name', $old);

            if ($exists) {
                // A correctly-named row already exists; drop the stale clone.
                $rows->delete();

                continue;
            }

            $rows->update([
                'name' => $new,
                'description' => $this->serviceDescription($new),
            ]);
        }
    }

    private function serviceDescription(string $name): string
    {
        return match ($name) {
            'Domestic Economy Flight Ticket' => 'Confirmed economy seat on a scheduled domestic flight with carry-on baggage included.',
            'International Business Class Ticket' => 'Business-class international fare with lounge access, priority boarding and enhanced baggage allowance.',
            'First Class Long-Haul Ticket' => 'First-class long-haul fare with lie-flat suite, premium dining and chauffeur transfer options.',
            default => 'EverythingNeed flight service.',
        };
    }

    // ── stale freight listings / requests ─────────────────────────────────

    private function removeStaleFreightContent(): void
    {
        if (Schema::hasTable('need_items')) {
            $itemIds = DB::table('need_items')
                ->whereIn('slug', self::STALE_ITEM_SLUGS)
                ->orWhereIn('name', [
                    'Pallet Freight Transport',
                    'Bulk Haulage (Per Trip)',
                    'Refrigerated Freight Transport',
                    'Construction Material Haulage',
                ])
                ->pluck('id')
                ->all();

            foreach ($itemIds as $id) {
                $this->dropGeneratedArt('seed/needs/'.$id.'.png');
            }

            if ($itemIds !== []) {
                DB::table('need_items')->whereIn('id', $itemIds)->delete();
            }
        }

        if (Schema::hasTable('need_requests')) {
            $requestIds = DB::table('need_requests')
                ->whereIn('request_number', self::STALE_REQUEST_NUMBERS)
                ->pluck('id')
                ->all();

            foreach ($requestIds as $id) {
                $this->dropGeneratedArt('seed/need-requests/'.$id.'.png');
            }

            if ($requestIds !== []) {
                // These are demo seed rows with no offers, bookings, scope
                // changes or events. Guard anyway so real user data is safe.
                foreach (['need_offers', 'need_bookings', 'need_scope_changes', 'need_request_events'] as $dependency) {
                    if (Schema::hasTable($dependency)
                        && DB::table($dependency)->whereIn('need_request_id', $requestIds)->exists()) {
                        return;
                    }
                }

                DB::table('need_requests')->whereIn('id', $requestIds)->delete();
            }
        }
    }

    // ── helpers ───────────────────────────────────────────────────────────

    private function repoint(string $table, string $column, string $from, string $to): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        DB::table($table)->where($column, $from)->update([$column => $to]);
    }

    private function dropGeneratedArt(string $path): void
    {
        try {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        } catch (\Throwable) {
            // Art cleanup is cosmetic; never fail the migration over it.
        }

        if (Schema::hasTable('media_items')) {
            try {
                DB::table('media_items')->where('path', $path)->where('disk', 'public')->delete();
            } catch (\Throwable) {
                // Ignore: media library is optional.
            }
        }
    }
};
