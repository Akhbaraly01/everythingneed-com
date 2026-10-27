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
        'agriculture' => ['Agriculture & Farming', 'leaf', '#16A34A', 11, [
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
            'https://images.unsplash.com/photo-1600607687920-4e26a5f06b14?w=600',
            'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4'],
        ['Floor Plan Layout', 'building', 'architectural-design', 150, 'fixed',
            'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?w=600', null],
        ['3D House Rendering', 'building', 'architectural-design', 300, 'fixed',
            'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=600', null],
        ['Cement & Blocks Supply', 'building', 'building-materials', 80, 'fixed',
            'https://images.unsplash.com/photo-1581579232465-24b872c9cc19?w=600', null],
        ['Roofing Materials', 'building', 'building-materials', 120, 'fixed',
            'https://images.unsplash.com/photo-1503023345278-b5d82b4295ed?w=600', null],
        ['General Building Contractor', 'building', 'building-contractors', 500, 'quote',
            'https://images.unsplash.com/photo-1541898995475-35720145718b?w=600',
            'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4'],
        ['Masonry & Bricklaying', 'building', 'building-trades', 60, 'fixed',
            'https://images.unsplash.com/photo-1531376668173-39885d881e21?w=600', null],
        ['Carpentry & Woodwork', 'building', 'building-trades', 70, 'fixed',
            'https://images.unsplash.com/photo-1558268135-e96544328693?w=600', null],
        ['Plumbing Installation', 'building', 'building-trades', 80, 'fixed',
            'https://images.unsplash.com/photo-1587592054513-d6fbb190f4bb?w=600', null],
        ['Electrical Wiring', 'building', 'building-trades', 90, 'fixed',
            'https://images.unsplash.com/photo-1577048316947-5e4883979760?w=600', null],
        ['Painting & Decorating', 'building', 'building-trades', 55, 'fixed',
            'https://images.unsplash.com/photo-1571718994442-47926b08e0c7?w=600', null],
        ['Tiling & Flooring', 'building', 'building-trades', 65, 'fixed',
            'https://images.unsplash.com/photo-1584321769998-94c60c5641e0?w=600', null],
        ['Roofing Installation', 'building', 'building-trades', 110, 'fixed',
            'https://images.unsplash.com/photo-1517796968768-47786ab9743d?w=600', null],
        ['Home Renovation', 'building', 'renovation-repair', 400, 'quote',
            'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=600', null],
        ['Interior Design', 'building', 'interior-exterior-design', 180, 'fixed',
            'https://images.unsplash.com/photo-1586023492115-4bb8243b2f2d?w=600', null],
        ['Exterior Design', 'building', 'interior-exterior-design', 200, 'fixed',
            'https://images.unsplash.com/photo-1500382017468-9049fed747ef?w=600', null],
        ['Property Inspection', 'building', 'property-inspection', 120, 'fixed',
            'https://images.unsplash.com/photo-1560518887-ce0a3525c682?w=600', null],
        ['Excavator Rental', 'building', 'construction-equipment-rental', 150, 'fixed',
            'https://images.unsplash.com/photo-1581579232465-24b872c9cc19?w=600', null],
        ['24/7 Emergency Repair', 'building', 'maintenance-emergency-repair', 90, 'fixed',
            'https://images.unsplash.com/photo-1571718994442-47926b08e0c7?w=600', null],
        // Agriculture & Farming
        ['Certified Maize Seeds', 'agriculture', 'seeds-seedlings', 12, 'fixed',
            'https://images.unsplash.com/photo-1615857717487-d7e7b1c6b7e5?w=600', null],
        ['Organic Fertilizer 50kg', 'agriculture', 'fertilizers-soil-amendments', 25, 'fixed',
            'https://images.unsplash.com/photo-1622266691229-6b3f8904c63c?w=600', null],
        ['Crop Protection Spray', 'agriculture', 'crop-protection', 18, 'fixed',
            'https://images.unsplash.com/photo-1622266691229-6b3f8904c63c?w=600', null],
        ['Hand Farm Tools Set', 'agriculture', 'farm-tools-equipment', 35, 'fixed',
            'https://images.unsplash.com/photo-1581091226825-a6a285a778c0?w=600', null],
        ['Drip Irrigation Kit', 'agriculture', 'irrigation', 90, 'fixed',
            'https://images.unsplash.com/photo-1623664382873-42672e0f8164?w=600', null],
        ['Tractor Rental per Day', 'agriculture', 'farm-machinery-rental', 80, 'fixed',
            'https://images.unsplash.com/photo-1553007472-92937334105d?w=600', null],
        ['Land Plowing Service', 'agriculture', 'land-preparation', 60, 'fixed',
            'https://images.unsplash.com/photo-1626084951388-5c571a2e1064?w=600', null],
        ['Harvesting Labor Crew', 'agriculture', 'planting-harvesting-labor', 70, 'fixed',
            'https://images.unsplash.com/photo-1626084951388-5c571a2e1064?w=600', null],
        ['Livestock Feeding', 'agriculture', 'livestock-poultry-services', 40, 'fixed',
            'https://images.unsplash.com/photo-1583327571391-1616934c65a3?w=600', null],
        ['Veterinary Checkup', 'agriculture', 'animal-health-veterinary', 50, 'fixed',
            'https://images.unsplash.com/photo-1576090118875-2e8414eb86c2?w=600', null],
        ['Poultry Feed Bag', 'agriculture', 'feed-supplies', 15, 'fixed',
            'https://images.unsplash.com/photo-1581091226825-a6a285a778c0?w=600', null],
        ['Farm Management Training', 'agriculture', 'agricultural-training', 100, 'fixed',
            'https://images.unsplash.com/photo-1516371183750-20e591254c77?w=600', null],
        ['Grain Storage Silo Rental', 'agriculture', 'storage-processing-packaging', 45, 'fixed',
            'https://images.unsplash.com/photo-1607082348723-7b6928b59910?w=600', null],
        ['Produce Delivery to Market', 'agriculture', 'transportation-logistics', 55, 'fixed',
            'https://images.unsplash.com/photo-1586517073762-b8283e4fb9e8?w=600', null],
        ['Fresh Maize Produce per kg', 'agriculture', 'produce-marketplace', 0.8, 'fixed',
            'https://images.unsplash.com/photo-1593262702581-cd46423b545e?w=600', null],
        ['Buyer Market Access', 'agriculture', 'buyers-market-access', 30, 'fixed',
            'https://images.unsplash.com/photo-1593262702581-cd46423b545e?w=600', null],
        ['Agricultural Consultation', 'agriculture', 'agricultural-consultations', 70, 'fixed',
            'https://images.unsplash.com/photo-1516371183750-20e591254c77?w=600', null],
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
