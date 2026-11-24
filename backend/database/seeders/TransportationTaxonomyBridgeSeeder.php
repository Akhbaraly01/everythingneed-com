<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Needs\Entities\NeedCategory;
use Modules\Services\Entities\ServiceCategory;

/**
 * Bridges the transportation project lane (`need_categories`) onto the
 * fixed-price transport taxonomy (`service_categories`), mirroring the
 * building bridge.
 *
 * The five transportation verticals are children of the `transportation`
 * root, so /needs/transportation rolls up every request and item underneath
 * them while each child keeps its own focused page and form schema.
 *
 * Idempotent: children are upserted by slug, the root mapping is refreshed.
 */
class TransportationTaxonomyBridgeSeeder extends Seeder
{
    public function run(): void
    {
        $needRoot = NeedCategory::where('slug', 'transportation')->first();
        $serviceRoot = ServiceCategory::where('slug', 'transport')->first();

        if (! $needRoot) {
            return;
        }

        if ($serviceRoot) {
            $needRoot->update(['service_category_id' => $serviceRoot->id]);
        }

        $schemas = [
            'passenger-transport' => [
                ['key' => 'trip_type', 'label' => 'Trip type', 'type' => 'select', 'required' => true, 'options' => ['City ride', 'Airport transfer', 'Intercity', 'Hourly hire', 'Group charter']],
                ['key' => 'pickup_address', 'label' => 'Pickup address', 'type' => 'text', 'required' => true],
                ['key' => 'dropoff_address', 'label' => 'Destination address', 'type' => 'text', 'required' => true],
                ['key' => 'passengers', 'label' => 'Number of passengers', 'type' => 'number', 'required' => true],
                ['key' => 'luggage_count', 'label' => 'Luggage pieces', 'type' => 'number', 'required' => false],
                ['key' => 'scheduled_for', 'label' => 'Pickup time', 'type' => 'date', 'required' => false],
            ],
            'moving-services' => [
                ['key' => 'move_type', 'label' => 'Move type', 'type' => 'select', 'required' => true, 'options' => ['House move', 'Office move', 'Single item', 'Packing only', 'Loading only']],
                ['key' => 'origin_address', 'label' => 'Pickup address', 'type' => 'text', 'required' => true],
                ['key' => 'destination_address', 'label' => 'Destination address', 'type' => 'text', 'required' => true],
                ['key' => 'floors', 'label' => 'Floors involved', 'type' => 'number', 'required' => false],
                ['key' => 'items_summary', 'label' => 'Items to move', 'type' => 'text', 'required' => true],
                ['key' => 'move_date', 'label' => 'Move date', 'type' => 'date', 'required' => false],
            ],
            'delivery-logistics' => [
                ['key' => 'delivery_type', 'label' => 'Delivery type', 'type' => 'select', 'required' => true, 'options' => ['Same-day parcel', 'Scheduled parcel', 'Grocery run', 'Document courier', 'Multi-stop']],
                ['key' => 'pickup_address', 'label' => 'Pickup address', 'type' => 'text', 'required' => true],
                ['key' => 'dropoff_address', 'label' => 'Delivery address', 'type' => 'text', 'required' => true],
                ['key' => 'package_size', 'label' => 'Package size', 'type' => 'select', 'required' => true, 'options' => ['Small envelope', 'Medium box', 'Large box', 'Pallet']],
                ['key' => 'package_weight_kg', 'label' => 'Weight (kg)', 'type' => 'number', 'required' => false],
                ['key' => 'delivery_window', 'label' => 'Delivery window', 'type' => 'text', 'required' => false],
            ],
            'vehicle-equipment-hire' => [
                ['key' => 'vehicle_type', 'label' => 'Vehicle type', 'type' => 'select', 'required' => true, 'options' => ['Car', 'Van', 'Pickup', 'Truck', 'Motorcycle', 'Trailer']],
                ['key' => 'rental_days', 'label' => 'Rental duration (days)', 'type' => 'number', 'required' => true],
                ['key' => 'delivery_or_pickup', 'label' => 'Delivery or pickup', 'type' => 'select', 'required' => true, 'options' => ['Delivery', 'Pickup', 'Both']],
                ['key' => 'driver_included', 'label' => 'Driver included?', 'type' => 'boolean', 'required' => false],
                ['key' => 'start_date', 'label' => 'Start date', 'type' => 'date', 'required' => false],
            ],
            'flight-services' => [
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
            ],
        ];

        // need slug => [name, service category slug, icon, color, sort, requires verified provider, description]
        $bridges = [
            ['passenger-transport', 'Passenger Transport', 'passenger-transport', 'car', '#3B82F6', 20, true, 'Request transport and receive provider quotes.'],
            ['moving-services', 'Moving & Relocation', 'moving-packing', 'truck', '#0EA5E9', 21, true, 'Request transport and receive provider quotes.'],
            ['delivery-logistics', 'Delivery & Logistics', 'courier', 'package', '#14B8A6', 22, false, 'Request transport and receive provider quotes.'],
            ['vehicle-equipment-hire', 'Vehicle & Equipment Hire', 'vehicle-equipment-hire', 'car', '#8B5CF6', 23, true, 'Request transport and receive provider quotes.'],
            ['flight-services', 'Flight Services', 'flight-services', 'plane', '#2563EB', 24, true, 'Search live fares, compare airlines, book seats, check in, track flight status and Request Your Need for custom flight itineraries.'],
        ];

        foreach ($bridges as [$slug, $name, $serviceSlug, $icon, $color, $sort, $requiresVerified, $description]) {
            $serviceChild = ServiceCategory::where('slug', $serviceSlug)
                ->where('parent_id', $serviceRoot?->id)
                ->first();

            NeedCategory::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'description' => $description,
                    'icon' => $icon,
                    'color' => $color,
                    'sort_order' => $sort,
                    'parent_id' => $needRoot->id,
                    'service_category_id' => $serviceChild?->id ?? $serviceRoot?->id,
                    'is_active' => true,
                    'form_schema' => $schemas[$slug],
                    'form_schema_version' => 1,
                    'requires_verified_provider' => $requiresVerified,
                ],
            );
        }
    }
}
