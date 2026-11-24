<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\BuildingServices\Entities\ServiceWorker;
use Modules\Needs\Entities\NeedCategory;
use Modules\Needs\Entities\NeedRequest;

/**
 * Building Services catalogue: every building vertical underneath
 * `building-services` gets its own providers, published listings and open
 * requests, so /needs/building-services is a complete vertical instead of
 * a single row.
 *
 * Runs AFTER BuildingServicesTaxonomyBridgeSeeder (the child categories must
 * exist first) and BEFORE PlaceholderImageSeeder (which paints the cards).
 *
 * Idempotent: workers upsert by email, items by slug, requests by their
 * request number.
 */
class BuildingServicesCatalogueSeeder extends Seeder
{
    public function run(): void
    {
        $categories = NeedCategory::query()
            ->whereIn('slug', [
                'building-services',
                'building-architectural-design',
                'building-materials',
                'building-contractors',
                'building-trades',
                'building-renovation-repair',
                'building-interior-exterior-design',
                'building-property-inspection',
                'building-equipment-rental',
                'building-emergency-repair',
            ])
            ->get()
            ->keyBy('slug');

        if ($categories->isEmpty()) {
            return;
        }

        $customer = User::where('email', 'customer@everythingneed.com')->first();

        $this->seedProviders();
        $this->seedItems($categories);
        $this->seedRequests($categories, $customer);
    }

    /**
     * One verified provider per building vertical, so every trade filter on
     * the Building Services page returns a real provider.
     */
    private function seedProviders(): void
    {
        // [email, name, worker_type, bio, hourly rate, years, jobs, rating]
        $providers = [
            ['kofi.architect@everythingneed.com', 'Kofi Mensah', 'architect', 'Chartered architect specialising in residential floor plans, elevations and permit-ready drawings.', 120.00, 14, 96, 4.9],
            ['ama.materials@everythingneed.com', 'Ama Boateng', 'general', 'Building materials supplier: cement, blocks, sand, gravel and roofing sheets delivered to site.', 45.00, 8, 210, 4.7],
            ['yaw.contractor@everythingneed.com', 'Yaw Owusu', 'contractor', 'General contractor for new builds, extensions and renovation: foundations, blockwork and finishing.', 95.00, 18, 143, 4.8],
            ['kofi.plumber@everythingneed.com', 'Kofi Asante', 'plumber', 'Licensed plumber for leak detection, pipe replacement, drainage and bathroom plumbing.', 60.00, 11, 188, 4.8],
            ['akosua.electrician@everythingneed.com', 'Akosua Frimpong', 'electrician', 'Certified electrician: wiring, distribution boards, lighting and safety inspections.', 65.00, 9, 152, 4.9],
            ['kwame.mason@everythingneed.com', 'Kwame Nkrumah', 'mason', 'Mason and bricklayer for walls, foundations, plastering and finishing.', 50.00, 12, 174, 4.6],
            ['efua.painter@everythingneed.com', 'Efua Sarpong', 'painter', 'Interior and exterior painting: preparation, plastering, priming and emulsion coats.', 45.00, 7, 129, 4.7],
            ['kojo.tiler@everythingneed.com', 'Kojo Darko', 'tiler', 'Floor and wall tiler: ceramic, porcelain and stone tiling with levelling and grouting.', 55.00, 10, 118, 4.7],
            ['selorm.roofer@everythingneed.com', 'Selorm Adjei', 'roofer', 'Roofing specialist: sheet installation, leak sealing, flashing and gutter replacement.', 58.00, 13, 105, 4.8],
            ['nana.inspector@everythingneed.com', 'Nana Addo', 'inspector', 'Building surveyor: pre-purchase, structural and condition inspections with written reports.', 90.00, 15, 87, 4.9],
            ['ali.welder@everythingneed.com', 'Ali Mahama', 'welder', 'Mobile welder and fabricator: gates, burglar bars, railings and structural steel repairs.', 52.00, 9, 83, 4.6],
            ['esi.hvac@everythingneed.com', 'Esi Quaye', 'hvac', 'HVAC technician: split-unit servicing, installation, gas refill and ducting.', 70.00, 8, 94, 4.7],
        ];

        foreach ($providers as [$email, $name, $type, $bio, $rate, $years, $jobs, $rating]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => Hash::make('password')]
            );

            UserRole::firstOrCreate(
                ['user_id' => $user->id, 'role' => 'worker']
            );

            ServiceWorker::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'full_name' => $name,
                    'phone' => '0244'.str_pad((string) (crc32($email) % 1000000), 6, '0', STR_PAD_LEFT),
                    'worker_type' => $type,
                    'bio' => $bio,
                    'hourly_rate' => $rate,
                    'experience_years' => $years,
                    'completed_jobs' => $jobs,
                    'is_available' => true,
                    'rating' => $rating,
                    'verification_status' => ServiceWorker::VERIFICATION_APPROVED,
                    'verified_at' => now(),
                    // Mon-Sat 08:00-18:00 so the availability engine matches.
                    'availability_days' => [1, 2, 3, 4, 5, 6],
                    'availability_start' => '08:00',
                    'availability_end' => '18:00',
                ]
            );
        }
    }

    /**
     * Published listings per vertical.
     *
     * @param  \Illuminate\Support\Collection<string, NeedCategory>  $categories
     */
    private function seedItems($categories): void
    {
        // [category slug, name, description, price, delivery estimate]
        $items = [
            ['building-architectural-design', 'House Plan Consultation', 'Architectural drawings and floor plans for a residential build, including 2D layout and elevations.', 250.00, '5-7 days'],
            ['building-architectural-design', '3D Exterior Rendering', 'Photorealistic 3D render of the approved exterior design for client sign-off.', 300.00, '4-6 days'],
            ['building-architectural-design', 'Structural Bill of Quantities', 'Itemised bill of quantities with material and labour estimates for a build project.', 180.00, '3-5 days'],
            ['building-materials', 'Cement and Blockwork Supply', '50 bags of Portland cement and 400 solid blocks delivered to site.', 420.00, '1-2 days'],
            ['building-materials', 'Sand and Gravel Supply', '8 tonnes of sharp sand and 10 tonnes of granite delivered by tipper.', 260.00, '1-2 days'],
            ['building-materials', 'Roofing Sheets Supply', 'Profiled zinc roofing sheets, ridge caps, nails and accessories.', 385.00, '2-3 days'],
            ['building-materials', 'Tiling and Flooring Supply', 'Ceramic floor tiles, wall tiles, adhesive and grout for a bathroom or kitchen.', 340.00, '2-3 days'],
            ['building-contractors', 'Foundation and Blockwork Contractor', 'Site clearing, foundations, concrete and blockwork for new builds.', 500.00, 'Quote based'],
            ['building-contractors', 'Second Fix Finishing Contract', 'Plastering, screeding, painting and finishing package for completed structures.', 420.00, 'Quote based'],
            ['building-trades', 'Kitchen Sink Plumbing Repair', 'Leak detection, pipe replacement, trap renewal and pressure testing.', 80.00, 'Same day'],
            ['building-trades', 'Residential Electrical Inspection', 'Safety inspection of wiring, switches, sockets and the distribution board with a written report.', 90.00, '2-3 days'],
            ['building-trades', 'Floor and Wall Tiling', 'Ceramic tile laying for floors and walls with levelling, adhesive and grouting.', 65.00, '2-4 days'],
            ['building-trades', 'Roof Leak Repair', 'Patching and sealing leaks on corrugated roofing sheets, including flashing checks.', 110.00, '1-2 days'],
            ['building-trades', 'Custom Steel Gate Fabrication', 'Fabrication and installation of a steel security gate for a residential entrance.', 380.00, '5-7 days'],
            ['building-trades', 'Split-Unit AC Servicing', 'Cleaning, servicing and gas top-up for a split-unit air conditioner.', 70.00, 'Same day'],
            ['building-renovation-repair', 'Interior Painting Service', 'Plastering, sanding and emulsion painting for interior rooms.', 55.00, '2-3 days'],
            ['building-renovation-repair', 'Bathroom Renovation', 'Full bathroom re-tiling, plumbing and fixture replacement.', 400.00, 'Quote based'],
            ['building-renovation-repair', 'Kitchen Cabinets Refit', 'Removal and refitting of kitchen units with hinge and handle replacement.', 320.00, '3-5 days'],
            ['building-interior-exterior-design', 'Interior Design Consultation', 'Space planning, colour and material selection for a living or dining space.', 180.00, '3-5 days'],
            ['building-interior-exterior-design', 'Exterior Facade Redesign', 'Facade concept, material palette and landscaping plan for a home exterior.', 200.00, '5-7 days'],
            ['building-property-inspection', 'Building Condition Inspection', 'Structural and condition report for pre-purchase or insurance purposes.', 120.00, '2-3 days'],
            ['building-property-inspection', 'Pre-Purchase Home Survey', 'Full survey of the structure, roof, electrical and plumbing systems with photographs.', 220.00, '3-4 days'],
            ['building-equipment-rental', 'Excavator Rental', 'Tracked excavator with operator for digging, trenching and site preparation.', 150.00, 'Per day'],
            ['building-equipment-rental', 'Concrete Mixer Rental', 'Site concrete mixer with delivery and collection included.', 45.00, 'Per day'],
            ['building-equipment-rental', 'Generator Rental', 'Silent diesel generator with fuel delivery for site power.', 120.00, 'Per day'],
            ['building-emergency-repair', 'Emergency Pipe Burst Repair', 'Same-day response for burst pipes and major leaks, including isolation and reconnection.', 90.00, 'Same day'],
            ['building-emergency-repair', 'Emergency Electrical Fault Callout', 'Isolate and repair a dangerous electrical fault, including board and socket faults.', 120.00, 'Same day'],
            ['building-emergency-repair', 'Blocked Drain Emergency Clearing', 'High-pressure drain jetting to clear a blocked sink, toilet or main line.', 85.00, 'Same day'],
            ['building-services', 'Handyman Visit (2h)', 'General repairs and installations: fittings, shelves, curtains and small plumbing fixes.', 40.00, 'Next available'],
            ['building-services', 'Site Visit and Quotation', 'On-site assessment of a building project with a written, itemised quotation.', 50.00, '1-2 days'],
        ];

        $now = now();

        foreach ($items as [$slug, $name, $description, $price, $estimate]) {
            $category = $categories->get($slug);

            if (! $category) {
                continue;
            }

            $itemSlug = Str::slug($name);

            $exists = \Illuminate\Support\Facades\DB::table('need_items')
                ->where('slug', $itemSlug)
                ->exists();

            if ($exists) {
                continue;
            }

            \Illuminate\Support\Facades\DB::table('need_items')->insert([
                'id' => Str::uuid(),
                'category_id' => $category->id,
                'name' => $name,
                'description' => $description,
                'price' => $price,
                'is_available' => true,
                'slug' => $itemSlug,
                'status' => 'published',
                'estimated_duration' => $estimate,
                'published_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Open requests per vertical so the Building Services page has a live
     * request feed for every category (not just the root).
     *
     * @param  \Illuminate\Support\Collection<string, NeedCategory>  $categories
     */
    private function seedRequests($categories, ?User $customer): void
    {
        if (! $customer) {
            return;
        }

        // [category slug, request number, title, description, min, max, location, days]
        $requests = [
            ['building-architectural-design', 'NR-BLD-ARCH-01', 'Three-bedroom house floor plan needed', 'Looking for ground and first floor plans for a three-bedroom house on a 10m x 20m plot.', 300, 600, 'Accra', 21],
            ['building-materials', 'NR-BLD-MAT-01', 'Cement and blocks needed for a boundary wall', 'Need 60 bags of cement and 600 blocks delivered to a residential site in East Legon.', 400, 900, 'East Legon', 7],
            ['building-contractors', 'NR-BLD-CON-01', 'Contractor needed for a single-storey house', 'Looking for an experienced contractor to handle foundation, blockwork and finishing for a single-storey build.', 8000, 18000, 'Tema', 45],
            ['building-trades', 'NR-BLD-TRD-01', 'Plumber needed for two bathroom leaks', 'Slow leaks under both bathroom basins plus a dripping shower mixer that needs replacing.', 80, 200, 'Osu', 5],
            ['building-trades', 'NR-BLD-TRD-02', 'Electrician needed for a new kitchen circuit', 'Need a dedicated circuit run for a kitchen oven, plus a distribution board upgrade.', 150, 350, 'Cantonments', 10],
            ['building-renovation-repair', 'NR-BLD-REN-01', 'Full interior repaint before move-in', 'Painting and plastering for a three-bedroom rental that must be ready for new tenants.', 400, 900, 'Labone', 14],
            ['building-interior-exterior-design', 'NR-BLD-INT-01', 'Interior design for a small open-plan living area', 'Need layout, colour and furniture recommendations for a small open-plan living and dining area.', 150, 400, 'Airport Residential', 21],
            ['building-property-inspection', 'NR-BLD-INS-01', 'Pre-purchase inspection of a house', 'Buying a two-bedroom house and need an independent condition and structural inspection report.', 150, 350, 'Dzorwulu', 7],
            ['building-equipment-rental', 'NR-BLD-EQP-01', 'Excavator needed for one week of site preparation', 'Need a tracked excavator with an operator for trenching and levelling on a residential plot.', 300, 700, 'Dome', 7],
            ['building-emergency-repair', 'NR-BLD-EMG-01', 'Burst pipe flooding a ground-floor store', 'A supply pipe burst overnight and water is coming into the store. Needs urgent isolation and repair.', 100, 300, 'Makola', 1],
            ['building-emergency-repair', 'NR-BLD-EMG-02', 'No power after a board trip', 'The distribution board keeps tripping and the whole unit has no power. Needs a same-day electrician.', 80, 250, 'Kaneshie', 1],
        ];

        foreach ($requests as [$slug, $number, $title, $description, $min, $max, $location, $days]) {
            $category = $categories->get($slug);

            if (! $category) {
                continue;
            }

            NeedRequest::firstOrCreate(
                ['request_number' => $number],
                [
                    'user_id' => $customer->id,
                    'category_id' => $category->id,
                    'title' => $title,
                    'description' => $description,
                    'budget_min' => $min,
                    'budget_max' => $max,
                    'currency' => 'USD',
                    'location' => $location,
                    'country' => 'Ghana',
                    'status' => NeedRequest::STATUS_OFFERED,
                    'deadline' => now()->addDays($days)->toDateString(),
                    'visibility' => NeedRequest::VISIBILITY_PUBLIC,
                ]
            );
        }
    }
}
