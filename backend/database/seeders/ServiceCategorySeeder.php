<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Services\Entities\ServiceCategory;
use Modules\Services\Entities\ServiceDefinition;

/**
 * Mega-phase M-1 / Plan 020: service taxonomy seed - real-world service
 * categories + subcategories with icons/colors for the grids, plus demo
 * services so every root category has live content with images/video/price.
 *
 * Idempotent: categories upsert by slug, demo services by exact name, and
 * legacy free-text rows are re-linked to the taxonomy on every run.
 *
 * Building & Construction covers architectural design (POS design, housing
 * architecture, floor plans), building materials, contractors & trades
 * (masons, carpenters, plumbers, electricians, painters, tilers, roofers),
 * renovation, interior/exterior design, property inspection, construction
 * equipment rental and maintenance/emergency repair.
 *
 * Agriculture & Farming covers seeds & seedlings, fertilizers, crop
 * protection, farm tools & equipment, irrigation, farm machinery rental,
 * land preparation, planting & harvesting labor, livestock & poultry,
 * animal health & veterinary, feed & supplies, agricultural training, farm
 * management support, storage/processing/packaging, transportation &
 * logistics, produce marketplace, buyers & market access and agricultural
 * consultations.
 */
class ServiceCategorySeeder extends Seeder
{
    /** slug => [name, icon, color, sort, subcategories [slug => name]] */
    private const TAXONOMY = [
        'home-cleaning' => ['Home Cleaning', 'sparkles', '#0EA5E9', 1, [
            'deep-cleaning' => 'Deep Cleaning',
            'housekeeping' => 'Regular Housekeeping',
            'office-cleaning' => 'Office Cleaning',
        ]],
        'repairs-maintenance' => ['Repairs & Maintenance', 'wrench', '#F59E0B', 2, [
            'appliance-repair' => 'Appliance Repair',
            'ac-repair' => 'AC & Fridge Servicing',
            'furniture-assembly' => 'Furniture Assembly',
        ]],
        'building' => ['Building & Construction', 'hammer', '#6366F1', 3, [
            'architectural-design' => 'Architectural Design & Floor Plans',
            'building-materials' => 'Building Materials',
            'building-contractors' => 'Building Contractors',
            'building-trades' => 'Masons, Carpenters, Plumbers, Electricians, Painters, Tilers, Roofers',
            'renovation-repair' => 'Renovation & Repair',
            'interior-exterior-design' => 'Interior & Exterior Design',
            'property-inspection' => 'Property Inspection',
            'construction-equipment-rental' => 'Construction Equipment Rental',
            'maintenance-emergency-repair' => 'Maintenance & Emergency Repair',
        ]],
        'electrical' => ['Electrical & Solar', 'zap', '#EAB308', 4, [
            'wiring' => 'Wiring & Rewiring',
            'solar-installation' => 'Solar Installation',
        ]],
        'plumbing' => ['Plumbing & Water', 'droplets', '#06B6D4', 5, [
            'leak-repair' => 'Leak Repair',
            'drainage' => 'Drainage & Sewage',
            'tank-pump' => 'Tanks & Pumps',
        ]],
        'beauty-wellness' => ['Beauty & Wellness', 'scissors', '#EC4899', 6, [
            'hair-styling' => 'Hair & Styling',
            'spa-massage' => 'Spa & Massage',
            'makeup' => 'Makeup & Events',
        ]],
        'events-catering' => ['Events & Catering', 'party', '#F97316', 7, [
            'catering' => 'Catering',
            'decoration' => 'Decoration & Styling',
            'photography' => 'Event Photography',
        ]],
        'transport' => ['Transport & Logistics', 'truck', '#14B8A6', 8, [
            'moving-packing' => 'Moving & Packing',
            'courier' => 'Courier & Delivery',
            'passenger-transport' => 'Passenger Transport',
            'vehicle-equipment-hire' => 'Vehicle & Equipment Hire',
            'flight-services' => 'Flight Services',
        ]],
        'professional' => ['Professional Services', 'briefcase', '#8B5CF6', 9, [
            'legal' => 'Legal Services',
            'accounting' => 'Accounting & Tax',
            'consulting' => 'Business Consulting',
        ]],
        'automobile' => ['Automobile Services', 'car', '#EF4444', 10, [
            'mechanic' => 'Mechanic & Diagnostics',
            'car-wash' => 'Car Wash & Detailing',
            'tyres-alignment' => 'Tyres & Alignment',
        ]],
        'vehicle-sales-services' => ['Vehicle Sales & Services', 'truck', '#DC2626', 11, [
            'cars' => 'Cars',
            'trucks-lorries' => 'Trucks & Lorries',
            'buses' => 'Buses',
            'tractors-agricultural' => 'Tractors & Agricultural Vehicles',
            'motorcycles' => 'Motorcycles',
            'tricycles' => 'Tricycles',
            'commercial-vehicles' => 'Commercial Vehicles',
            'parts-accessories' => 'Vehicle Parts & Accessories',
            'vehicle-inspection' => 'Vehicle Inspection',
            'repairs-maintenance' => 'Vehicle Repairs & Maintenance',
            'diagnostics' => 'Vehicle Diagnostics',
            'bodywork-painting' => 'Bodywork & Painting',
            'tyres-batteries' => 'Tyres & Batteries',
            'towing-roadside' => 'Towing & Roadside Assistance',
        ]],
        'agriculture' => ['Agriculture & Farming', 'leaf', '#16A34A', 12, [
            'seeds-seedlings' => 'Seeds & Seedlings',
            'fertilizers-soil-amendments' => 'Fertilizers & Soil Amendments',
            'crop-protection' => 'Crop Protection Products',
            'farm-tools-equipment' => 'Farm Tools & Equipment',
            'irrigation' => 'Irrigation Systems',
            'farm-machinery-rental' => 'Farm Machinery & Rental',
            'land-preparation' => 'Land Preparation',
            'planting-harvesting-labor' => 'Planting & Harvesting Labor',
            'livestock-poultry-services' => 'Livestock & Poultry Services',
            'animal-health-veterinary' => 'Animal Health & Veterinary',
            'feed-supplies' => 'Feed & Farming Supplies',
            'agricultural-training' => 'Agricultural Training',
            'farm-management-support' => 'Farm Management Support',
            'storage-processing-packaging' => 'Storage, Processing & Packaging',
            'transportation-logistics' => 'Transportation & Logistics',
            'produce-marketplace' => 'Produce Marketplace',
            'buyers-market-access' => 'Buyers & Market Access',
            'agricultural-consultations' => 'Agricultural Consultations',
        ]],
    ];

    /** [name, category slug, child slug|null, price, unit, image_url, video_url|null] */
    private const DEMO_SERVICES = [
        // Building & Construction
        ['House Plan Design', 'building', 'architectural-design', 250, 'fixed',
            null,
            'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4'],
        ['Floor Plan Layout', 'building', 'architectural-design', 150, 'fixed',
            null, null],
        ['3D House Rendering', 'building', 'architectural-design', 300, 'fixed',
            null, null],
        ['Cement & Blocks Supply', 'building', 'building-materials', 80, 'fixed',
            null, null],
        ['Roofing Materials', 'building', 'building-materials', 120, 'fixed',
            null, null],
        ['General Building Contractor', 'building', 'building-contractors', 500, 'quote',
            null,
            'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4'],
        ['Masonry & Bricklaying', 'building', 'building-trades', 60, 'fixed',
            null, null],
        ['Carpentry & Woodwork', 'building', 'building-trades', 70, 'fixed',
            null, null],
        ['Plumbing Installation', 'building', 'building-trades', 80, 'fixed',
            null, null],
        ['Electrical Wiring', 'building', 'building-trades', 90, 'fixed',
            null, null],
        ['Painting & Decorating', 'building', 'building-trades', 55, 'fixed',
            null, null],
        ['Tiling & Flooring', 'building', 'building-trades', 65, 'fixed',
            null, null],
        ['Roofing Installation', 'building', 'building-trades', 110, 'fixed',
            null, null],
        ['Home Renovation', 'building', 'renovation-repair', 400, 'quote',
            null, null],
        ['Interior Design', 'building', 'interior-exterior-design', 180, 'fixed',
            null, null],
        ['Exterior Design', 'building', 'interior-exterior-design', 200, 'fixed',
            null, null],
        ['Property Inspection', 'building', 'property-inspection', 120, 'fixed',
            null, null],
        ['Excavator Rental', 'building', 'construction-equipment-rental', 150, 'fixed',
            null, null],
        ['24/7 Emergency Repair', 'building', 'maintenance-emergency-repair', 90, 'fixed',
            null, null],
        // Transport & Logistics - artwork is generated locally (no external
        // URL) so the cards always have a live, transport-specific image.
        ['Airport Transfer (Private Car)', 'transport', 'passenger-transport', 45, 'fixed', null, null],
        ['City Ride (Up to 5 km)', 'transport', 'passenger-transport', 12, 'fixed', null, null],
        ['Intercity Passenger Coach', 'transport', 'passenger-transport', 35, 'per_hour', null, null],
        ['House Moving Service', 'transport', 'moving-packing', 80, 'fixed', null, null],
        ['Office Relocation', 'transport', 'moving-packing', 200, 'quote', null, null],
        ['Packing and Loading Only', 'transport', 'moving-packing', 45, 'fixed', null, null],
        ['Same-Day Parcel Delivery', 'transport', 'courier', 15, 'fixed', null, null],
        ['Grocery Delivery Run', 'transport', 'courier', 8, 'fixed', null, null],
        ['Multi-Stop Courier', 'transport', 'courier', 30, 'fixed', null, null],
        ['Van Rental (Per Day)', 'transport', 'vehicle-equipment-hire', 55, 'per_day', null, null],
        ['Pickup Truck Rental (Per Day)', 'transport', 'vehicle-equipment-hire', 75, 'per_day', null, null],
        ['Car Rental with Driver (Per Day)', 'transport', 'vehicle-equipment-hire', 90, 'per_day', null, null],
        // Passenger flight inventory. These mirror the canonical rows kept in
        // sync by 2026_11_10_000002_repair_freight_to_flight_services.php so a
        // re-seed never resurrects the legacy freight listings.
        ['Domestic Economy Flight Ticket', 'transport', 'flight-services', 120, 'fixed', null, null],
        ['International Business Class Ticket', 'transport', 'flight-services', 350, 'quote', null, null],
        ['First Class Long-Haul Ticket', 'transport', 'flight-services', 480, 'quote', null, null],
        // Agriculture & Farming
        ['Certified Maize Seeds', 'agriculture', 'seeds-seedlings', 12, 'fixed',
            null, null],
        ['Organic Fertilizer 50kg', 'agriculture', 'fertilizers-soil-amendments', 25, 'fixed',
            null, null],
        ['Crop Protection Spray', 'agriculture', 'crop-protection', 18, 'fixed',
            null, null],
        ['Hand Farm Tools Set', 'agriculture', 'farm-tools-equipment', 35, 'fixed',
            null, null],
        ['Drip Irrigation Kit', 'agriculture', 'irrigation', 90, 'fixed',
            null, null],
        ['Tractor Rental per Day', 'agriculture', 'farm-machinery-rental', 80, 'fixed',
            null, null],
        ['Land Plowing Service', 'agriculture', 'land-preparation', 60, 'fixed',
            null, null],
        ['Harvesting Labor Crew', 'agriculture', 'planting-harvesting-labor', 70, 'fixed',
            null, null],
        ['Livestock Feeding', 'agriculture', 'livestock-poultry-services', 40, 'fixed',
            null, null],
        ['Veterinary Checkup', 'agriculture', 'animal-health-veterinary', 50, 'fixed',
            null, null],
        ['Poultry Feed Bag', 'agriculture', 'feed-supplies', 15, 'fixed',
            null, null],
        ['Farm Management Training', 'agriculture', 'agricultural-training', 100, 'fixed',
            null, null],
        ['Grain Storage Silo Rental', 'agriculture', 'storage-processing-packaging', 45, 'fixed',
            null, null],
        ['Produce Delivery to Market', 'agriculture', 'transportation-logistics', 55, 'fixed',
            null, null],
        ['Fresh Maize Produce per kg', 'agriculture', 'produce-marketplace', 0.8, 'fixed',
            null, null],
        ['Buyer Market Access', 'agriculture', 'buyers-market-access', 30, 'fixed',
            null, null],
        ['Agricultural Consultation', 'agriculture', 'agricultural-consultations', 70, 'fixed',
            null, null],
    ];

    public function run(): void
    {
        $subcategoryIds = [];

        foreach (self::TAXONOMY as $slug => [$name, $icon, $color, $sort, $children]) {
            $root = ServiceCategory::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'icon' => $icon,
                    'color' => $color,
                    'sort_order' => $sort,
                    'parent_id' => null,
                    'is_active' => true,
                ]
            );

            foreach ($children as $childSlug => $childName) {
                $child = ServiceCategory::updateOrCreate(
                    ['slug' => $childSlug],
                    [
                        'name' => $childName,
                        'icon' => $icon,
                        'color' => $color,
                        'sort_order' => $sort,
                        'parent_id' => $root->id,
                        'is_active' => true,
                    ]
                );
                $subcategoryIds[$childSlug] = $child->id;
            }

            $subcategoryIds[$slug] = $root->id;
        }

        // Re-link legacy free-text rows ("Building Services" etc.) so the
        // catalogue filter and the grids agree.
        foreach (ServiceCategory::all() as $category) {
            \Modules\Services\Entities\ServiceDefinition::whereNull('category_id')
                ->where('category', 'ilike', $category->name)
                ->update(['category_id' => $category->id]);
        }
        \Modules\Services\Entities\ServiceDefinition::whereNull('category_id')
            ->where('category', 'ilike', 'Building%')
            ->update(['category_id' => $subcategoryIds['building']]);

        foreach (self::DEMO_SERVICES as [$name, $rootSlug, $childSlug, $price, $pricing, $imageUrl, $videoUrl]) {
            if (\Modules\Services\Entities\ServiceDefinition::where('name', $name)->exists()) {
                continue;
            }

            \Modules\Services\Entities\ServiceDefinition::create([
                'name' => $name,
                'category' => \Modules\Services\Entities\ServiceCategory::find($subcategoryIds[$rootSlug])->name,
                'category_id' => $subcategoryIds[$childSlug] ?? $subcategoryIds[$rootSlug],
                'description' => 'EverythingNeed demo service for local development.',
                'image_url' => $imageUrl,
                'video_url' => $videoUrl,
                'provider' => 'EverythingNeed Verified Partners',
                'pricing_mode' => $pricing,
                'base_price' => $price,
                'currency' => 'USD',
                'location' => 'Accra',
                'availability' => ['days' => 'Mon-Sat', 'hours' => '08:00-18:00'],
                'requires_booking' => true,
                'requires_payment' => false,
                'status' => \Modules\Services\Entities\ServiceDefinition::STATUS_ACTIVE,
            ]);
        }
    }
}
