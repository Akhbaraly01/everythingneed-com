<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Products\Entities\Product;
use Modules\Vendors\Entities\Vendor;

/**
 * Building Materials catalogue seed.
 *
 * Creates a verified materials vendor and publishes sample building-material
 * products so the "Building Materials" subcategory has live, purchasable
 * catalogue content. Products flow through the existing cart → checkout
 * (PlaceProductOrder) → inventory reservation pipeline — no duplicate
 * purchasing engine is introduced.
 *
 * Idempotent: products are upserted by SKU; the vendor is firstOrCreate'd by
 * email so re-seeding never duplicates rows.
 */
class BuildingMaterialsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $vendorUser = User::firstOrCreate(
            ['email' => 'materials@everythingneed.com'],
            ['name' => 'Building Materials Depot', 'password' => bcrypt('password')]
        );

        $vendor = Vendor::firstOrCreate(
            ['user_id' => $vendorUser->id],
            [
                'store_name' => 'Building Materials Depot',
                'slug' => 'building-materials-depot',
                'category' => 'building-materials',
                'description' => 'Cement, blocks, roofing, tiles, paint and construction supplies.',
                'is_verified' => true,
                'rating' => 4.7,
            ]
        );

        $now = now();

        $materials = [
            // [name, description, subcategory, price, stock, sku, unit]
            ['Ordinary Portland Cement (50kg bag)', 'General-purpose cement for concrete, mortar and blockwork.', 'Cement & Concrete', 8.50, 500, 'CEM-50KG', 'bag'],
            ['Sandcrete Blocks (9 inch)', 'Hollow sandcrete blocks for walling.', 'Blocks & Bricks', 2.10, 2000, 'BLK-9IN', 'piece'],
            ['Sharp Sand (cubic metre)', 'Washed sharp sand for concrete and rendering.', 'Sand & Aggregates', 45.00, 120, 'SAND-M3', 'cubic metre'],
            ['Gravel / Granite (3/4 inch, cubic metre)', 'Coarse aggregate for reinforced concrete.', 'Sand & Aggregates', 55.00, 90, 'GRAVEL-M3', 'cubic metre'],
            ['Corrugated Roofing Sheet (3m)', 'Pre-painted galvanized roofing sheet.', 'Roofing Sheets', 28.00, 300, 'ROOF-3M', 'sheet'],
            ['Roofing Nails (1kg packet)', 'Galvanized roofing nails.', 'Roofing Sheets', 4.50, 500, 'ROOF-NAILS-1KG', 'packet'],
            ['Ceramic Floor Tiles (box, 2sqm)', 'Box of floor tiles, approx 2 square metres.', 'Tiles & Flooring', 32.00, 150, 'TILE-FLR-2M2', 'box'],
            ['Wall Paint (20 litre bucket)', 'Emulsion paint for interior/exterior walls.', 'Paint & Coatings', 65.00, 80, 'PAINT-20L', 'bucket'],
            ['PVC Pipe (4 inch, 6m)', 'PVC drainage/soil pipe, 6 metre length.', 'Plumbing Supplies', 22.00, 100, 'PVC-4IN-6M', 'piece'],
            ['12mm Reinforcement Steel (12m)', 'High-yield deformed rebar for concrete reinforcement.', 'Reinforcement Steel', 35.00, 400, 'REBAR-12MM', 'piece'],
            ['Common Nails (5kg packet)', 'General-purpose construction nails.', 'Fasteners & Fittings', 12.00, 250, 'NAILS-5KG', 'packet'],
            ['Plywood Board (4x8, 12mm)', '12mm plywood sheet for formwork and sheathing.', 'Timber & Carpentry', 48.00, 60, 'PLY-12MM-4X8', 'piece'],
            ['Safety Helmet (yellow)', 'Hard hat for site safety.', 'Safety Equipment', 9.00, 150, 'HELMET-YEL', 'piece'],
            ['Protective Work Gloves (pair)', 'Heavy-duty work gloves.', 'Safety Equipment', 3.50, 300, 'GLOVES-PR', 'pair'],
            ['Door Lock Set (mortise)', 'Mortise lockset for timber doors.', 'Doors & Windows', 18.00, 120, 'LOCK-MORTISE', 'set'],
        ];

        foreach ($materials as [$name, $description, $subcategory, $price, $stock, $sku, $unit]) {
            Product::updateOrCreate(
                ['sku' => $sku],
                [
                    'vendor_id' => $vendor->id,
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'description' => $description,
                    'category' => 'building-materials',
                    'subcategory' => $subcategory,
                    'price' => $price,
                    'compare_price' => null,
                    'currency' => 'USD',
                    'tax_rate' => 0,
                    'discount_percent' => 0,
                    'featured' => false,
                    'publication_state' => 'published',
                    'specifications' => ['unit_of_sale' => $unit],
                    'attributes' => ['category' => 'building-materials', 'unit' => $unit],
                    'shipping' => ['requires_shipping' => true],
                    'image_url' => '/placeholder.svg',
                    'images' => [],
                    'video_url' => null,
                    'production_video_url' => null,
                    'stock_quantity' => $stock,
                    'is_active' => true,
                    'approved_at' => $now,
                    'rating' => null,
                    'reviews_count' => 0,
                ]
            );
        }
    }
}
