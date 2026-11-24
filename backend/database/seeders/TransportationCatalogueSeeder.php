<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Needs\Entities\NeedCategory;
use Modules\Needs\Entities\NeedRequest;
use Modules\Rides\Entities\Driver;
use Modules\Rides\Entities\Vehicle;

/**
 * Transportation catalogue: every transport vertical underneath
 * `transportation` gets its own published listings and open requests, and
 * the Rides fleet gets a spread of real drivers and vehicles so the
 * passenger, moving, delivery, hire and freight lanes all have content.
 *
 * Runs AFTER TransportationTaxonomyBridgeSeeder (the child categories must
 * exist first) and BEFORE PlaceholderImageSeeder (which paints the cards).
 *
 * Idempotent: drivers upsert by email, vehicles by plate, items by slug and
 * requests by their request number.
 */
class TransportationCatalogueSeeder extends Seeder
{
    public function run(): void
    {
        $categories = NeedCategory::query()
            ->whereIn('slug', [
                'transportation',
                'passenger-transport',
                'moving-services',
                'delivery-logistics',
                'vehicle-equipment-hire',
                'flight-services',
            ])
            ->get()
            ->keyBy('slug');

        if ($categories->isEmpty()) {
            return;
        }

        $customer = User::where('email', 'customer@everythingneed.com')->first();

        $this->seedFleet();
        $this->seedItems($categories);
        $this->seedRequests($categories, $customer);
    }

    /**
     * Drivers and vehicles across the transport verticals.
     *
     * The demo fleet is approved: these are the providers the seeded
     * bookings are matched against, and only an approved provider may quote
     * or serve. A self-registered driver still starts as `pending` and is
     * approved by an administrator.
     */
    private function seedFleet(): void
    {
        // [email, name, phone, licence, vehicle type, plate, make, model, year, colour, passengers, kg, lanes]
        $fleet = [
            ['kofi.taxi@everythingneed.com', 'Kofi Taxi', '+233 24 700 1001', 'GH-DL-90211', 'Economy', 'GH-AA-1001', 'Toyota', 'Corolla', 2021, 'Silver', 4, 500, ['passenger-transport']],
            ['ama.taxi@everythingneed.com', 'Ama Taxi', '+233 20 700 1002', 'GH-DL-90212', 'Comfort', 'GH-AA-1002', 'Hyundai', 'Accent', 2022, 'Black', 4, 450, ['passenger-transport']],
            ['yaw.mover@everythingneed.com', 'Yaw Mover', '+233 24 700 1003', 'GH-DL-90213', 'Van', 'GH-GB-2001', 'Nissan', 'NV350', 2019, 'White', 8, 1200, ['moving-services', 'vehicle-equipment-hire']],
            ['efua.mover@everythingneed.com', 'Efua Mover', '+233 20 700 1004', 'GH-DL-90214', 'Truck', 'GH-GB-2002', 'Isuzu', 'F-Series', 2018, 'Blue', 3, 3000, ['moving-services']],
            ['kojo.delivery@everythingneed.com', 'Kojo Delivery', '+233 24 700 1005', 'GH-DL-90215', 'Motorcycle Courier', 'GH-MC-3001', 'Honda', 'CB125', 2023, 'Red', 1, 40, ['delivery-logistics']],
            ['selorm.freight@everythingneed.com', 'Selorm Cargo', '+233 20 700 1006', 'GH-DL-90216', 'Flatbed Truck', 'GH-GB-2003', 'Mercedes', 'Atego', 2020, 'Green', 3, 5000, ['moving-services']],
            ['nana.hire@everythingneed.com', 'Nana Hire', '+233 24 700 1007', 'GH-DL-90217', 'Pickup', 'GH-PK-4001', 'Ford', 'Ranger', 2021, 'Grey', 5, 1000, ['vehicle-equipment-hire', 'delivery-logistics']],
            ['adjoa.hire@everythingneed.com', 'Adjoa Hire', '+233 20 700 1008', 'GH-DL-90218', 'Bus', 'GH-BU-5001', 'Toyota', 'Coaster', 2017, 'Yellow', 30, 2000, ['vehicle-equipment-hire', 'passenger-transport']],
        ];

        foreach ($fleet as [$email, $name, $phone, $licence, $type, $plate, $make, $model, $year, $colour, $passengers, $kg, $lanes]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => Hash::make('password'), 'email_verified_at' => now()]
            );

            UserRole::firstOrCreate(
                ['user_id' => $user->id, 'role' => 'worker']
            );

            $driver = Driver::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'full_name' => $name,
                    'phone' => $phone,
                    'license_number' => $licence,
                    'vehicle_type' => $type,
                    'is_available' => true,
                    'rating' => 4.7,
                    'total_rides' => 0,
                    'latitude' => 5.6037,
                    'longitude' => -0.1870,
                    'home_city' => 'Accra',
                    'service_types' => $lanes,
                    'verification_status' => Driver::VERIFICATION_APPROVED,
                    'verified_at' => now(),
                    'bio' => "{$name} works with EverythingNeed as a verified {$type} provider.",
                ]
            );

            Vehicle::updateOrCreate(
                ['license_plate' => $plate],
                [
                    'driver_id' => $driver->id,
                    'make' => $make,
                    'model' => $model,
                    'year' => $year,
                    'color' => $colour,
                    'vehicle_type' => $type,
                    'capacity_passengers' => $passengers,
                    'capacity_kg' => $kg,
                    'is_active' => true,
                    'verification_status' => Driver::VERIFICATION_APPROVED,
                ]
            );
        }
    }

    /**
     * Published listings per transport vertical.
     *
     * @param  Collection<string, NeedCategory>  $categories
     */
    private function seedItems($categories): void
    {
        // [category slug, name, description, price, duration]
        $items = [
            ['passenger-transport', 'Airport Transfer (Private Car)', 'Door-to-door private car transfer to Kotoka International Airport with flight monitoring.', 45.00, '45 minutes'],
            ['passenger-transport', 'City Ride (Up to 5 km)', 'Comfortable city ride for up to five kilometres with a verified driver.', 12.00, '20 minutes'],
            ['passenger-transport', 'Intercity Coach to Kumasi', 'Scheduled intercity coach service with air conditioning and luggage space.', 35.00, '4 hours'],
            ['passenger-transport', 'Hourly Chauffeur Hire', 'Chauffeur with vehicle hired by the hour for meetings and events.', 45.00, 'Per hour'],
            ['moving-services', 'House Moving Service', 'Two movers with a van for local house moves, including loading and unloading.', 80.00, 'Half day'],
            ['moving-services', 'Office Relocation', 'Full office move with packing, loading, transport and unpacking.', 200.00, '1 day'],
            ['moving-services', 'Packing and Loading Only', 'Professional packing of household items and loading onto your own vehicle.', 45.00, '4 hours'],
            ['moving-services', 'Single Item Furniture Transport', 'Transport of a single bulky item such as a sofa or a mattress.', 35.00, '2 hours'],
            ['delivery-logistics', 'Same-Day Parcel Delivery', 'Urgent document and parcel delivery within the city, collected within two hours.', 15.00, '4 hours'],
            ['delivery-logistics', 'Grocery Delivery Run', 'Weekly grocery delivery from local stores with a reusable bag return.', 8.00, '2 hours'],
            ['delivery-logistics', 'Multi-Stop Courier', 'Multi-stop courier run for businesses, up to eight stops per route.', 30.00, '1 day'],
            ['delivery-logistics', 'Motorcycle Courier', 'Fast motorcycle courier for small parcels and urgent documents.', 6.00, '45 minutes'],
            ['vehicle-equipment-hire', 'Van Rental (Per Day)', 'Cargo van rental for moving and deliveries, delivered to and collected from site.', 55.00, 'Per day'],
            ['vehicle-equipment-hire', 'Pickup Truck Rental (Per Day)', 'Pickup truck rental with a driver for bulk loads and site deliveries.', 75.00, 'Per day'],
            ['vehicle-equipment-hire', 'Car Rental with Driver (Per Day)', 'Comfortable car and driver hired by the day for business or leisure.', 90.00, 'Per day'],
            ['vehicle-equipment-hire', 'Bus and Coach Hire', 'Minibus or coach hire with a driver for group travel and events.', 250.00, 'Per day'],
            ['flight-services', 'Economy Class Flight (Accra → Kumasi)', 'Scheduled economy-class passenger flight with carry-on baggage.', 120.00, 'Per seat'],
            ['flight-services', 'Business Class Flight (Accra → London)', 'Business-class long-haul flight with lounge access and extra baggage.', 350.00, 'Per seat'],
            ['flight-services', 'First Class Flight (Accra → New York)', 'First-class international flight with premium dining and lie-flat seats.', 480.00, 'Per seat'],
            ['flight-services', 'Premium Economy Flight (Accra → Dubai)', 'Premium-economy flight with priority boarding and extra legroom.', 140.00, 'Per seat'],
            ['transportation', 'Local Moving Help', 'Two movers with a van for local moves across the city.', 60.00, 'Half day'],
        ];

        $now = now();

        foreach ($items as [$slug, $name, $description, $price, $estimate]) {
            $category = $categories->get($slug);

            if (! $category) {
                continue;
            }

            $itemSlug = Str::slug($name);

            $exists = DB::table('need_items')->where('slug', $itemSlug)->exists();

            if ($exists) {
                continue;
            }

            DB::table('need_items')->insert([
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
     * Open transport requests per vertical.
     *
     * @param  Collection<string, NeedCategory>  $categories
     */
    private function seedRequests($categories, ?User $customer): void
    {
        if (! $customer) {
            return;
        }

        // [category slug, request number, title, description, min, max, location, days]
        $requests = [
            ['passenger-transport', 'NR-TRN-PAS-01', 'Airport transfer needed at 6am', 'Need a private car to Kotoka International Airport for a 9am flight. Two passengers and two suitcases.', 40, 80, 'Accra', 3],
            ['passenger-transport', 'NR-TRN-PAS-02', 'Monthly airport drop-off arrangement', 'Looking for a reliable driver for a monthly airport run, same flight time each month.', 35, 70, 'Airport Residential', 10],
            ['moving-services', 'NR-TRN-MOV-01', 'Move a two-bedroom flat to Tema', 'Sofa, beds, fridge and about twenty boxes. Building has a lift on the fourth floor.', 150, 400, 'Cantonments', 14],
            ['moving-services', 'NR-TRN-MOV-02', 'Move office desks and filing cabinets', 'Four desks, six chairs and two filing cabinets to move to a new office in Airport.', 120, 350, 'Airport Residential', 21],
            ['delivery-logistics', 'NR-TRN-DEL-01', 'Legal documents needed across town today', 'Urgent delivery of a set of legal documents from a law firm to the Tema court by 3pm.', 15, 40, 'Accra', 1],
            ['delivery-logistics', 'NR-TRN-DEL-02', 'Weekly grocery delivery', 'Recurring weekly grocery delivery for a household of four, mostly pantry staples.', 8, 20, 'Osu', 7],
            ['vehicle-equipment-hire', 'NR-TRN-HIR-01', 'Van needed for three days', 'Need a cargo van for three days to move workshop equipment and stock between branches.', 120, 260, 'Spintex', 5],
            ['vehicle-equipment-hire', 'NR-TRN-HIR-02', 'Bus hire for a company outing', 'Hiring a 30-seater bus with a driver for a day trip to Aburi.', 200, 450, 'Accra', 14],
            ['flight-services', 'NR-FLT-01', 'Return flight to Kumasi', 'Economy return flight for two passengers to Kumasi.', 400, 900, 'Tema', 7],
            ['flight-services', 'NR-FLT-02', 'Business flight to London', 'Business-class flight to London for a conference.', 200, 500, 'Dome', 4],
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
