<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Needs\Entities\NeedCategory;
use Modules\Services\Entities\ServiceCategory;

/**
 * Bridges the vehicle sales & services project lane (`need_categories`) onto
 * the fixed-price service taxonomy (`service_categories`).
 *
 * Each vehicle subcategory maps to the matching service category so a
 * vehicle listing posted through Needs can be matched to the same service
 * taxonomy the booking flow uses.
 *
 * Idempotent: root mapping and child categories are upserted by slug.
 */
class VehicleSalesTaxonomyBridgeSeeder extends Seeder
{
    public function run(): void
    {
        $needRoot = NeedCategory::where('slug', 'vehicle-sales-services')->first();
        $serviceRoot = ServiceCategory::where('slug', 'vehicle-sales-services')->first();

        if (! $needRoot || ! $serviceRoot) {
            return;
        }

        $needRoot->update(['service_category_id' => $serviceRoot->id]);

        $schemas = [
            'cars' => [
                ['key' => 'make', 'label' => 'Make', 'type' => 'text', 'required' => true],
                ['key' => 'model', 'label' => 'Model', 'type' => 'text', 'required' => true],
                ['key' => 'year', 'label' => 'Year', 'type' => 'number', 'required' => true],
                ['key' => 'condition', 'label' => 'Condition', 'type' => 'select', 'required' => true, 'options' => ['New', 'Used', 'Certified Pre-Owned', 'Salvage']],
                ['key' => 'mileage', 'label' => 'Mileage (km)', 'type' => 'number', 'required' => false],
                ['key' => 'fuel_type', 'label' => 'Fuel type', 'type' => 'select', 'required' => false, 'options' => ['Petrol', 'Diesel', 'Electric', 'Hybrid', 'CNG']],
                ['key' => 'transmission', 'label' => 'Transmission', 'type' => 'select', 'required' => false, 'options' => ['Manual', 'Automatic', 'CVT']],
                ['key' => 'registration_status', 'label' => 'Registration status', 'type' => 'select', 'required' => false, 'options' => ['Registered', 'Not registered', 'Expired']],
                ['key' => 'price', 'label' => 'Asking price', 'type' => 'number', 'required' => true],
                ['key' => 'location', 'label' => 'Location', 'type' => 'text', 'required' => true],
                ['key' => 'inspection_requested', 'label' => 'Inspection requested', 'type' => 'boolean', 'required' => false],
            ],
            'trucks-lorries' => [
                ['key' => 'make', 'label' => 'Make', 'type' => 'text', 'required' => true],
                ['key' => 'model', 'label' => 'Model', 'type' => 'text', 'required' => true],
                ['key' => 'year', 'label' => 'Year', 'type' => 'number', 'required' => true],
                ['key' => 'condition', 'label' => 'Condition', 'type' => 'select', 'required' => true, 'options' => ['New', 'Used', 'Certified Pre-Owned', 'Salvage']],
                ['key' => 'payload_kg', 'label' => 'Payload capacity (kg)', 'type' => 'number', 'required' => false],
                ['key' => 'body_type', 'label' => 'Body type', 'type' => 'select', 'required' => false, 'options' => ['Flatbed', 'Box', 'Tipper', 'Tanker', 'Refrigerated', 'Curtainsider']],
                ['key' => 'price', 'label' => 'Asking price', 'type' => 'number', 'required' => true],
                ['key' => 'location', 'label' => 'Location', 'type' => 'text', 'required' => true],
            ],
            'buses' => [
                ['key' => 'make', 'label' => 'Make', 'type' => 'text', 'required' => true],
                ['key' => 'model', 'label' => 'Model', 'type' => 'text', 'required' => true],
                ['key' => 'year', 'label' => 'Year', 'type' => 'number', 'required' => true],
                ['key' => 'capacity', 'label' => 'Passenger capacity', 'type' => 'number', 'required' => true],
                ['key' => 'condition', 'label' => 'Condition', 'type' => 'select', 'required' => true, 'options' => ['New', 'Used', 'Certified Pre-Owned', 'Salvage']],
                ['key' => 'price', 'label' => 'Asking price', 'type' => 'number', 'required' => true],
                ['key' => 'location', 'label' => 'Location', 'type' => 'text', 'required' => true],
            ],
            'tractors-agricultural' => [
                ['key' => 'make', 'label' => 'Make', 'type' => 'text', 'required' => true],
                ['key' => 'model', 'label' => 'Model', 'type' => 'text', 'required' => true],
                ['key' => 'year', 'label' => 'Year', 'type' => 'number', 'required' => true],
                ['key' => 'horsepower', 'label' => 'Horsepower', 'type' => 'number', 'required' => false],
                ['key' => 'condition', 'label' => 'Condition', 'type' => 'select', 'required' => true, 'options' => ['New', 'Used', 'Certified Pre-Owned', 'Salvage']],
                ['key' => 'price', 'label' => 'Asking price', 'type' => 'number', 'required' => true],
                ['key' => 'location', 'label' => 'Location', 'type' => 'text', 'required' => true],
            ],
            'motorcycles' => [
                ['key' => 'make', 'label' => 'Make', 'type' => 'text', 'required' => true],
                ['key' => 'model', 'label' => 'Model', 'type' => 'text', 'required' => true],
                ['key' => 'year', 'label' => 'Year', 'type' => 'number', 'required' => true],
                ['key' => 'engine_cc', 'label' => 'Engine capacity (cc)', 'type' => 'number', 'required' => false],
                ['key' => 'condition', 'label' => 'Condition', 'type' => 'select', 'required' => true, 'options' => ['New', 'Used', 'Certified Pre-Owned', 'Salvage']],
                ['key' => 'price', 'label' => 'Asking price', 'type' => 'number', 'required' => true],
                ['key' => 'location', 'label' => 'Location', 'type' => 'text', 'required' => true],
            ],
            'tricycles' => [
                ['key' => 'make', 'label' => 'Make', 'type' => 'text', 'required' => true],
                ['key' => 'model', 'label' => 'Model', 'type' => 'text', 'required' => true],
                ['key' => 'year', 'label' => 'Year', 'type' => 'number', 'required' => true],
                ['key' => 'condition', 'label' => 'Condition', 'type' => 'select', 'required' => true, 'options' => ['New', 'Used', 'Certified Pre-Owned', 'Salvage']],
                ['key' => 'price', 'label' => 'Asking price', 'type' => 'number', 'required' => true],
                ['key' => 'location', 'label' => 'Location', 'type' => 'text', 'required' => true],
            ],
            'commercial-vehicles' => [
                ['key' => 'make', 'label' => 'Make', 'type' => 'text', 'required' => true],
                ['key' => 'model', 'label' => 'Model', 'type' => 'text', 'required' => true],
                ['key' => 'year', 'label' => 'Year', 'type' => 'number', 'required' => true],
                ['key' => 'vehicle_type', 'label' => 'Vehicle type', 'type' => 'select', 'required' => false, 'options' => ['Van', 'Pickup', 'Box truck', 'Semi-truck', 'Trailer']],
                ['key' => 'condition', 'label' => 'Condition', 'type' => 'select', 'required' => true, 'options' => ['New', 'Used', 'Certified Pre-Owned', 'Salvage']],
                ['key' => 'price', 'label' => 'Asking price', 'type' => 'number', 'required' => true],
                ['key' => 'location', 'label' => 'Location', 'type' => 'text', 'required' => true],
            ],
            'parts-accessories' => [
                ['key' => 'part_type', 'label' => 'Part type', 'type' => 'select', 'required' => true, 'options' => ['Engine', 'Brake', 'Suspension', 'Electrical', 'Body', 'Interior', 'Wheel', 'Battery', 'Filter', 'Other']],
                ['key' => 'compatible_make', 'label' => 'Compatible make', 'type' => 'text', 'required' => false],
                ['key' => 'compatible_model', 'label' => 'Compatible model', 'type' => 'text', 'required' => false],
                ['key' => 'condition', 'label' => 'Condition', 'type' => 'select', 'required' => true, 'options' => ['New', 'Used', 'Refurbished']],
                ['key' => 'price', 'label' => 'Price', 'type' => 'number', 'required' => true],
                ['key' => 'location', 'label' => 'Location', 'type' => 'text', 'required' => true],
            ],
            'vehicle-inspection' => [
                ['key' => 'inspection_type', 'label' => 'Inspection type', 'type' => 'select', 'required' => true, 'options' => ['Pre-purchase', 'Annual safety', 'Emissions', 'Pre-trip', 'Insurance']],
                ['key' => 'vehicle_make', 'label' => 'Vehicle make', 'type' => 'text', 'required' => true],
                ['key' => 'vehicle_model', 'label' => 'Vehicle model', 'type' => 'text', 'required' => true],
                ['key' => 'vehicle_year', 'label' => 'Vehicle year', 'type' => 'number', 'required' => true],
                ['key' => 'location', 'label' => 'Vehicle location', 'type' => 'text', 'required' => true],
                ['key' => 'preferred_date', 'label' => 'Preferred inspection date', 'type' => 'date', 'required' => false],
            ],
            'repairs-maintenance' => [
                ['key' => 'service_type', 'label' => 'Service type', 'type' => 'select', 'required' => true, 'options' => ['Oil change', 'Brake service', 'Engine repair', 'Transmission repair', 'Electrical repair', 'Bodywork', 'Painting', 'Tyre replacement', 'Battery service', 'Air conditioning', 'General servicing', 'Other']],
                ['key' => 'vehicle_make', 'label' => 'Vehicle make', 'type' => 'text', 'required' => true],
                ['key' => 'vehicle_model', 'label' => 'Vehicle model', 'type' => 'text', 'required' => true],
                ['key' => 'vehicle_year', 'label' => 'Vehicle year', 'type' => 'number', 'required' => true],
                ['key' => 'issue_description', 'label' => 'Issue description', 'type' => 'text', 'required' => true],
                ['key' => 'location', 'label' => 'Service location', 'type' => 'text', 'required' => true],
                ['key' => 'preferred_date', 'label' => 'Preferred service date', 'type' => 'date', 'required' => false],
            ],
            'diagnostics' => [
                ['key' => 'diagnostic_type', 'label' => 'Diagnostic type', 'type' => 'select', 'required' => true, 'options' => ['Engine check', 'Electrical system', 'Transmission', 'Brake system', 'Suspension', 'Full vehicle scan', 'Other']],
                ['key' => 'vehicle_make', 'label' => 'Vehicle make', 'type' => 'text', 'required' => true],
                ['key' => 'vehicle_model', 'label' => 'Vehicle model', 'type' => 'text', 'required' => true],
                ['key' => 'vehicle_year', 'label' => 'Vehicle year', 'type' => 'number', 'required' => true],
                ['key' => 'symptoms', 'label' => 'Symptoms observed', 'type' => 'text', 'required' => false],
                ['key' => 'location', 'label' => 'Service location', 'type' => 'text', 'required' => true],
            ],
            'bodywork-painting' => [
                ['key' => 'work_type', 'label' => 'Work type', 'type' => 'select', 'required' => true, 'options' => ['Dent repair', 'Scratch repair', 'Panel replacement', 'Full respray', 'Partial respray', 'Rust treatment', 'Bumper repair', 'Glass replacement', 'Other']],
                ['key' => 'vehicle_make', 'label' => 'Vehicle make', 'type' => 'text', 'required' => true],
                ['key' => 'vehicle_model', 'label' => 'Vehicle model', 'type' => 'text', 'required' => true],
                ['key' => 'vehicle_year', 'label' => 'Vehicle year', 'type' => 'number', 'required' => true],
                ['key' => 'affected_area', 'label' => 'Affected area', 'type' => 'text', 'required' => false],
                ['key' => 'location', 'label' => 'Service location', 'type' => 'text', 'required' => true],
            ],
            'tyres-batteries' => [
                ['key' => 'item_type', 'label' => 'Item type', 'type' => 'select', 'required' => true, 'options' => ['Tyres', 'Battery', 'Both']],
                ['key' => 'vehicle_make', 'label' => 'Vehicle make', 'type' => 'text', 'required' => true],
                ['key' => 'vehicle_model', 'label' => 'Vehicle model', 'type' => 'text', 'required' => true],
                ['key' => 'vehicle_year', 'label' => 'Vehicle year', 'type' => 'number', 'required' => true],
                ['key' => 'quantity', 'label' => 'Quantity', 'type' => 'number', 'required' => false],
                ['key' => 'fitting_required', 'label' => 'Fitting required', 'type' => 'boolean', 'required' => false],
                ['key' => 'location', 'label' => 'Service location', 'type' => 'text', 'required' => true],
            ],
            'towing-roadside' => [
                ['key' => 'service_type', 'label' => 'Service type', 'type' => 'select', 'required' => true, 'options' => ['Towing', 'Roadside assistance', 'Jump start', 'Tyre change', 'Fuel delivery', 'Lockout service', 'Winching', 'Other']],
                ['key' => 'vehicle_make', 'label' => 'Vehicle make', 'type' => 'text', 'required' => true],
                ['key' => 'vehicle_model', 'label' => 'Vehicle model', 'type' => 'text', 'required' => true],
                ['key' => 'vehicle_year', 'label' => 'Vehicle year', 'type' => 'number', 'required' => true],
                ['key' => 'current_location', 'label' => 'Current location', 'type' => 'text', 'required' => true],
                ['key' => 'destination', 'label' => 'Destination (for towing)', 'type' => 'text', 'required' => false],
                ['key' => 'urgency', 'label' => 'Urgency', 'type' => 'select', 'required' => false, 'options' => ['Immediate', 'Same day', 'Within 24 hours']],
            ],
        ];

        // need slug => [name, service category slug, icon, color, sort, requires verified provider]
        $bridges = [
            ['cars', 'Cars', 'cars', 'car', '#DC2626', 30, false],
            ['trucks-lorries', 'Trucks & Lorries', 'trucks-lorries', 'truck', '#DC2626', 31, false],
            ['buses', 'Buses', 'buses', 'bus', '#DC2626', 32, false],
            ['tractors-agricultural', 'Tractors & Agricultural Vehicles', 'tractors-agricultural', 'tractor', '#DC2626', 33, false],
            ['motorcycles', 'Motorcycles', 'motorcycles', 'motorbike', '#DC2626', 34, false],
            ['tricycles', 'Tricycles', 'tricycles', 'bicycle', '#DC2626', 35, false],
            ['commercial-vehicles', 'Commercial Vehicles', 'commercial-vehicles', 'truck', '#DC2626', 36, false],
            ['parts-accessories', 'Vehicle Parts & Accessories', 'parts-accessories', 'package', '#DC2626', 37, false],
            ['vehicle-inspection', 'Vehicle Inspection', 'vehicle-inspection', 'clipboard-check', '#DC2626', 38, true],
            ['repairs-maintenance', 'Vehicle Repairs & Maintenance', 'repairs-maintenance', 'wrench', '#DC2626', 39, true],
            ['diagnostics', 'Vehicle Diagnostics', 'diagnostics', 'cpu', '#DC2626', 40, true],
            ['bodywork-painting', 'Bodywork & Painting', 'bodywork-painting', 'paintbrush', '#DC2626', 41, true],
            ['tyres-batteries', 'Tyres & Batteries', 'tyres-batteries', 'package', '#DC2626', 42, false],
            ['towing-roadside', 'Towing & Roadside Assistance', 'towing-roadside', 'truck', '#DC2626', 43, true],
        ];

        foreach ($bridges as [$slug, $name, $serviceSlug, $icon, $color, $sort, $requiresVerified]) {
            $serviceChild = ServiceCategory::where('slug', $serviceSlug)
                ->where('parent_id', $serviceRoot->id)
                ->first();

            NeedCategory::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'description' => 'Post a vehicle need and receive quotes from verified providers.',
                    'icon' => $icon,
                    'color' => $color,
                    'sort_order' => $sort,
                    'parent_id' => $needRoot->id,
                    'service_category_id' => $serviceChild?->id ?? $serviceRoot->id,
                    'is_active' => true,
                    'form_schema' => $schemas[$slug],
                    'form_schema_version' => 1,
                    'requires_verified_provider' => $requiresVerified,
                ],
            );
        }
    }
}
