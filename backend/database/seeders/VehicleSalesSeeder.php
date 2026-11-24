<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VehicleSalesSeeder extends Seeder
{
    public function run(): void
    {
        $vendor = DB::table('vendors')->first();
        if (!$vendor) {
            return;
        }

        $now = now();

        // 1) Seed vehicle_types taxonomy
        $this->seedVehicleTypes();

        // 2) Seed spare parts
        $this->seedSpareParts($vendor->id, $now);

        // 3) Seed diverse vehicle listings
        $vehicles = [
            // Cars
            [
                'title' => '2022 Toyota Corolla LE',
                'make' => 'Toyota', 'model' => 'Corolla', 'year' => 2022,
                'condition' => 'certified_pre_owned', 'vehicle_type' => 'car', 'body_type' => 'sedan',
                'color' => 'Silver', 'trim' => 'LE',
                'mileage_km' => 24500, 'fuel_type' => 'petrol', 'transmission' => 'automatic',
                'engine_cc' => '1.8L', 'seating_capacity' => 5,
                'registration_status' => 'registered', 'vin' => 'JT2BU1EE8L2123456',
                'location' => 'Accra, Ghana', 'price' => 18500.00, 'currency' => 'USD',
                'is_negotiable' => true, 'warranty_info' => 'Balance of factory warranty until 2025',
                'service_history' => 'Full service history at Toyota dealer',
                'description' => 'Well-maintained 2022 Toyota Corolla LE with low mileage. Certified pre-owned with full service history.',
                'image_url' => null,
                'images' => json_encode([
                    null,
                    null,
                ]),
                'specifications' => json_encode(['seats' => 5, 'doors' => 4, 'fuel_tank' => '50L']),
            ],
            // SUV
            [
                'title' => '2021 Toyota RAV4 Adventure',
                'make' => 'Toyota', 'model' => 'RAV4', 'year' => 2021,
                'condition' => 'used', 'vehicle_type' => 'suv', 'body_type' => 'suv',
                'color' => 'Blue', 'trim' => 'Adventure',
                'mileage_km' => 32000, 'fuel_type' => 'hybrid', 'transmission' => 'cvt',
                'engine_cc' => '2.5L', 'seating_capacity' => 5,
                'registration_status' => 'registered', 'vin' => 'JTFRA01K0K2123456',
                'location' => 'Accra, Ghana', 'price' => 28500.00, 'currency' => 'USD',
                'is_negotiable' => true, 'warranty_info' => 'Powertrain warranty until 2026',
                'service_history' => 'Service records available',
                'description' => 'Toyota RAV4 Adventure hybrid SUV. AWD, fuel-efficient, spacious.',
                'image_url' => null,
                'images' => json_encode([null]),
                'specifications' => json_encode(['seats' => 5, 'doors' => 5, 'drive' => 'AWD']),
            ],
            // Truck / Pickup
            [
                'title' => '2020 Ford Ranger XLT',
                'make' => 'Ford', 'model' => 'Ranger', 'year' => 2020,
                'condition' => 'used', 'vehicle_type' => 'truck', 'body_type' => 'pickup',
                'color' => 'Red', 'trim' => 'XLT',
                'mileage_km' => 45000, 'fuel_type' => 'diesel', 'transmission' => 'manual',
                'engine_cc' => '2.2L', 'seating_capacity' => 5, 'load_capacity_kg' => 1000,
                'registration_status' => 'registered', 'vin' => 'MMA0AX42A02123456',
                'location' => 'Kumasi, Ghana', 'price' => 22000.00, 'currency' => 'USD',
                'is_negotiable' => false, 'warranty_info' => null,
                'service_history' => 'Regular maintenance, last service at 40,000km',
                'description' => 'Rugged Ford Ranger XLT pickup truck. Ideal for commercial use and off-road adventures.',
                'image_url' => null,
                'images' => json_encode([null]),
                'specifications' => json_encode(['seats' => 5, 'doors' => 4, 'payload_kg' => 1000]),
            ],
            // Van
            [
                'title' => '2019 Hyundai H100',
                'make' => 'Hyundai', 'model' => 'H100', 'year' => 2019,
                'condition' => 'used', 'vehicle_type' => 'van', 'body_type' => 'van',
                'color' => 'White', 'trim' => 'Cargo',
                'mileage_km' => 68000, 'fuel_type' => 'diesel', 'transmission' => 'manual',
                'engine_cc' => '2.5L', 'seating_capacity' => 3, 'load_capacity_kg' => 1200,
                'registration_status' => 'registered', 'vin' => 'KMJHG17DH1U123456',
                'location' => 'Tamale, Ghana', 'price' => 15500.00, 'currency' => 'USD',
                'is_negotiable' => true, 'warranty_info' => null,
                'service_history' => 'Engine overhauled at 60,000km',
                'description' => 'Commercial Hyundai H100 van with cargo box. Well maintained for delivery business.',
                'image_url' => null,
                'images' => json_encode([null]),
                'specifications' => json_encode(['seats' => 3, 'doors' => 2, 'cargo_volume' => '6.5m³']),
            ],
            // Motorcycle
            [
                'title' => '2021 Honda CB150R',
                'make' => 'Honda', 'model' => 'CB150R', 'year' => 2021,
                'condition' => 'used', 'vehicle_type' => 'motorcycle', 'body_type' => 'naked',
                'color' => 'Black', 'trim' => 'Standard',
                'mileage_km' => 8500, 'fuel_type' => 'petrol', 'transmission' => 'manual',
                'engine_cc' => '149cc', 'seating_capacity' => 2,
                'registration_status' => 'registered', 'vin' => 'JH2SC57E0LK123456',
                'location' => 'Accra, Ghana', 'price' => 2800.00, 'currency' => 'USD',
                'is_negotiable' => true, 'warranty_info' => null,
                'service_history' => 'Regular servicing at Honda dealer',
                'description' => '2021 Honda CB150R street motorcycle. Excellent condition, very low mileage.',
                'image_url' => null,
                'images' => json_encode([null]),
                'specifications' => json_encode(['engine_type' => 'Single cylinder', 'cooling' => 'Air-cooled']),
            ],
            // Motorcycle - Scooter
            [
                'title' => '2020 Vespa Primavera 150',
                'make' => 'Vespa', 'model' => 'Primavera 150', 'year' => 2020,
                'condition' => 'used', 'vehicle_type' => 'motorcycle', 'body_type' => 'scooter',
                'color' => 'Green', 'trim' => 'Primavera',
                'mileage_km' => 5500, 'fuel_type' => 'petrol', 'transmission' => 'automatic',
                'engine_cc' => '155cc', 'seating_capacity' => 2,
                'registration_status' => 'registered', 'vin' => 'ZAPC564A0L0012345',
                'location' => 'Accra, Ghana', 'price' => 3200.00, 'currency' => 'USD',
                'is_negotiable' => false, 'warranty_info' => null,
                'service_history' => 'Full service history',
                'description' => 'Stylish Vespa Primavera 150 scooter. Perfect for city commuting.',
                'image_url' => null,
                'images' => json_encode([null]),
                'specifications' => json_encode(['engine_type' => 'Single cylinder', 'cooling' => 'Air-cooled']),
            ],
            // Bus
            [
                'title' => '2018 Toyota Hiace Commuter',
                'make' => 'Toyota', 'model' => 'Hiace', 'year' => 2018,
                'condition' => 'certified_pre_owned', 'vehicle_type' => 'bus', 'body_type' => 'bus',
                'color' => 'White', 'trim' => 'Commuter',
                'mileage_km' => 89000, 'fuel_type' => 'diesel', 'transmission' => 'manual',
                'engine_cc' => '2.8L', 'seating_capacity' => 14,
                'registration_status' => 'registered', 'vin' => 'JTFYT22H0J0123456',
                'location' => 'Accra, Ghana', 'price' => 32000.00, 'currency' => 'USD',
                'is_negotiable' => true, 'warranty_info' => 'Certified pre-owned warranty 12 months',
                'service_history' => 'Full Toyota service history',
                'description' => '14-seater Toyota Hiace Commuter bus. Ideal for school transport or staff shuttle.',
                'image_url' => null,
                'images' => json_encode([
                    null,
                    null,
                ]),
                'specifications' => json_encode(['seats' => 14, 'doors' => 4]),
            ],
            // Tricycle
            [
                'title' => '2022 Bajaj RE Three-Wheeler',
                'make' => 'Bajaj', 'model' => 'RE', 'year' => 2022,
                'condition' => 'used', 'vehicle_type' => 'tricycle', 'body_type' => 'tricycle',
                'color' => 'Yellow', 'trim' => 'RE',
                'mileage_km' => 12000, 'fuel_type' => 'petrol', 'transmission' => 'manual',
                'engine_cc' => '213cc', 'seating_capacity' => 3,
                'registration_status' => 'registered', 'vin' => 'MD2AABRE201234567',
                'location' => 'Kumasi, Ghana', 'price' => 2200.00, 'currency' => 'USD',
                'is_negotiable' => true, 'warranty_info' => null,
                'service_history' => 'Regular maintenance',
                'description' => 'Bajaj RE three-wheeler tricycle. Popular for commercial transport and delivery.',
                'image_url' => null,
                'images' => json_encode([null]),
                'specifications' => json_encode(['seats' => 3, 'fuel_tank' => '8L']),
            ],
            // Tractor
            [
                'title' => '2019 Massey Ferguson MF-385 Tractor',
                'make' => 'Massey Ferguson', 'model' => 'MF-385', 'year' => 2019,
                'condition' => 'used', 'vehicle_type' => 'tractor', 'body_type' => 'tractor_unit',
                'color' => 'Red', 'trim' => 'MF-385',
                'mileage_km' => 3500, 'fuel_type' => 'diesel', 'transmission' => 'manual',
                'engine_cc' => '4.4L',
                'registration_status' => 'registered', 'vin' => 'AGCMF385201912345',
                'location' => 'Tamale, Ghana', 'price' => 25000.00, 'currency' => 'USD',
                'is_negotiable' => true, 'warranty_info' => null,
                'service_history' => 'Serviced every 250 hours',
                'description' => 'Massey Ferguson MF-385 85HP tractor. Ideal for plowing, hauling, and agricultural work.',
                'image_url' => null,
                'images' => json_encode([null]),
                'specifications' => json_encode(['horsepower' => '85HP', 'drive' => '4WD', 'fuel_tank' => '68L']),
            ],
            // Heavy Machinery - Excavator
            [
                'title' => '2020 Caterpillar 320 Excavator',
                'make' => 'Caterpillar', 'model' => '320', 'year' => 2020,
                'condition' => 'used', 'vehicle_type' => 'heavy_machinery', 'body_type' => 'excavator',
                'color' => 'Yellow', 'trim' => '320',
                'mileage_km' => 2500, 'fuel_type' => 'diesel', 'transmission' => 'automatic',
                'engine_cc' => '4.4L', 'load_capacity_kg' => 20000,
                'registration_status' => 'not_registered', 'vin' => 'CAT32020201234567',
                'location' => 'Tema, Ghana', 'price' => 85000.00, 'currency' => 'USD',
                'is_negotiable' => false, 'warranty_info' => '6 months parts warranty',
                'service_history' => 'Full CAT service records',
                'description' => 'Caterpillar 320 hydraulic excavator. 20-ton class, ideal for construction and earthmoving.',
                'image_url' => null,
                'images' => json_encode([null]),
                'specifications' => json_encode(['operating_weight' => '20,000kg', 'engine_power' => '122kW']),
            ],
            // Trailer
            [
                'title' => '2021 Flatbed Trailer 40ft',
                'make' => 'Schmitz', 'model' => 'S.KO', 'year' => 2021,
                'condition' => 'new', 'vehicle_type' => 'trailer', 'body_type' => 'flatbed',
                'color' => 'Silver', 'trim' => 'S.KO Cool',
                'mileage_km' => null, 'fuel_type' => null, 'transmission' => null,
                'load_capacity_kg' => 24000,
                'registration_status' => 'not_registered', 'vin' => 'SMZSKO2021123456',
                'location' => 'Tema, Ghana', 'price' => 18000.00, 'currency' => 'USD',
                'is_negotiable' => true, 'warranty_info' => '2 years manufacturer warranty',
                'service_history' => null,
                'description' => 'Brand new Schmitz 40ft flatbed trailer. Heavy-duty for freight transport.',
                'image_url' => null,
                'images' => json_encode([null]),
                'specifications' => json_encode(['length' => '40ft', 'max_payload' => '24,000kg']),
            ],
            // Car - Hatchback
            [
                'title' => '2023 Toyota Yaris Hatchback',
                'make' => 'Toyota', 'model' => 'Yaris', 'year' => 2023,
                'condition' => 'new', 'vehicle_type' => 'car', 'body_type' => 'hatchback',
                'color' => 'Pearl White', 'trim' => 'SE',
                'mileage_km' => 150, 'fuel_type' => 'petrol', 'transmission' => 'automatic',
                'engine_cc' => '1.5L', 'seating_capacity' => 5,
                'registration_status' => 'registered', 'vin' => 'VNKBT3DC0P0123456',
                'location' => 'Accra, Ghana', 'price' => 16500.00, 'currency' => 'USD',
                'is_negotiable' => false, 'warranty_info' => '3 years/100,000km factory warranty',
                'service_history' => 'New vehicle, first service at 5,000km',
                'description' => 'Brand new 2023 Toyota Yaris SE hatchback. Fuel-efficient, compact, perfect for city driving.',
                'image_url' => null,
                'images' => json_encode([null]),
                'specifications' => json_encode(['seats' => 5, 'doors' => 5, 'fuel_tank' => '42L']),
            ],
        ];

        foreach ($vehicles as $vehicle) {
            // Skip if this vehicle (by VIN) already exists
            $exists = DB::table('vehicle_listings')->where('vin', $vehicle['vin'])->exists();
            if ($exists) {
                continue;
            }
            DB::table('vehicle_listings')->insert(array_merge($vehicle, [
                'vendor_id' => $vendor->id,
                'slug' => Str::slug($vehicle['title']) . '-' . Str::random(6),
                'id' => Str::uuid(),
                'is_active' => true,
                'is_sold' => false,
                'approved_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    private function seedVehicleTypes(): void
    {
        $types = [
            ['name' => 'Cars', 'code' => 'car', 'icon' => 'car', 'sort_order' => 1],
            ['name' => 'SUVs', 'code' => 'suv', 'icon' => 'car', 'sort_order' => 2],
            ['name' => 'Trucks & Lorries', 'code' => 'truck', 'icon' => 'truck', 'sort_order' => 3],
            ['name' => 'Vans', 'code' => 'van', 'icon' => 'truck', 'sort_order' => 4],
            ['name' => 'Buses', 'code' => 'bus', 'icon' => 'bus', 'sort_order' => 5],
            ['name' => 'Motorcycles', 'code' => 'motorcycle', 'icon' => 'bike', 'sort_order' => 6],
            ['name' => 'Tricycles', 'code' => 'tricycle', 'icon' => 'bike', 'sort_order' => 7],
            ['name' => 'Tractors & Agricultural', 'code' => 'tractor', 'icon' => 'tractor', 'sort_order' => 8],
            ['name' => 'Heavy Machinery', 'code' => 'heavy_machinery', 'icon' => 'truck', 'sort_order' => 9],
            ['name' => 'Trailers', 'code' => 'trailer', 'icon' => 'truck', 'sort_order' => 10],
        ];

        $now = now();
        foreach ($types as $type) {
            $slug = Str::slug($type['name']);
            $payload = [
                'name' => $type['name'],
                'code' => $type['code'],
                'icon' => $type['icon'],
                'sort_order' => $type['sort_order'],
                'is_active' => true,
                'updated_at' => $now,
            ];

            if (DB::table('vehicle_types')->where('slug', $slug)->exists()) {
                DB::table('vehicle_types')->where('slug', $slug)->update($payload);
            } else {
                DB::table('vehicle_types')->insert(array_merge($payload, [
                    'id' => (string) Str::uuid(),
                    'slug' => $slug,
                    'created_at' => $now,
                ]));
            }
        }
    }

    private function seedSpareParts(string $vendorId, $now): void
    {
        $parts = [
            [
                'title' => 'Toyota Engine Oil Filter OEM',
                'part_number' => 'TOY-OF-001',
                'category' => 'engine',
                'condition' => 'new',
                'compatible_makes' => json_encode(['Toyota']),
                'compatible_models' => json_encode(['Corolla', 'Camry', 'Yaris', 'RAV4']),
                'compatible_years' => '2010-2024',
                'compatible_vehicle_types' => json_encode(['car', 'suv']),
                'stock_quantity' => 50,
                'price' => 12.50,
                'currency' => 'USD',
                'brand' => 'Toyota OEM',
                'description' => 'Genuine Toyota engine oil filter. Fits most Toyota models from 2010-2024.',
                'image_url' => null,
                'specifications' => json_encode(['thread_size' => 'M20x1.5']),
            ],
            [
                'title' => 'Brake Pad Set — Front Axle',
                'part_number' => 'BP-FA-002',
                'category' => 'brakes',
                'condition' => 'new',
                'compatible_makes' => json_encode(['Toyota', 'Honda', 'Nissan']),
                'compatible_models' => json_encode(['Corolla', 'Civic', 'Sentra']),
                'compatible_years' => '2015-2023',
                'compatible_vehicle_types' => json_encode(['car']),
                'stock_quantity' => 30,
                'price' => 45.00,
                'currency' => 'USD',
                'brand' => 'Bosch',
                'description' => 'Premium front brake pad set. Low-noise, high-durability compound.',
                'image_url' => null,
                'specifications' => json_encode(['position' => 'front', 'quantity' => '4 pads']),
            ],
            [
                'title' => 'Heavy Duty Truck Tyre 11R22.5',
                'part_number' => 'TYR-HD-003',
                'category' => 'tyres',
                'condition' => 'new',
                'compatible_makes' => json_encode(['Ford', 'Mercedes', 'Volvo']),
                'compatible_models' => json_encode(['Ranger', 'Actros', 'FH']),
                'compatible_years' => '2015-2024',
                'compatible_vehicle_types' => json_encode(['truck', 'bus', 'trailer']),
                'stock_quantity' => 16,
                'price' => 350.00,
                'currency' => 'USD',
                'brand' => 'Michelin',
                'description' => 'Heavy-duty truck tyre 11R22.5. Long tread life, all-position.',
                'image_url' => null,
                'specifications' => json_encode(['size' => '11R22.5', 'load_index' => '148/145']),
            ],
            [
                'title' => 'Honda Motorcycle Chain Kit',
                'part_number' => 'MC-CH-004',
                'category' => 'transmission',
                'condition' => 'new',
                'compatible_makes' => json_encode(['Honda']),
                'compatible_models' => json_encode(['CB150R', 'CB125', 'CG125']),
                'compatible_years' => '2018-2024',
                'compatible_vehicle_types' => json_encode(['motorcycle']),
                'stock_quantity' => 20,
                'price' => 28.00,
                'currency' => 'USD',
                'brand' => 'Honda OEM',
                'description' => 'Motorcycle chain and sprocket kit for Honda CB series.',
                'image_url' => null,
                'specifications' => json_encode(['chain_size' => '420', 'teeth' => '14T/42T']),
            ],
            [
                'title' => 'Tractor Hydraulic Pump MF-385',
                'part_number' => 'TR-HP-005',
                'category' => 'engine',
                'condition' => 'refurbished',
                'compatible_makes' => json_encode(['Massey Ferguson']),
                'compatible_models' => json_encode(['MF-385', 'MF-375']),
                'compatible_years' => '2015-2024',
                'compatible_vehicle_types' => json_encode(['tractor']),
                'stock_quantity' => 5,
                'price' => 420.00,
                'currency' => 'USD',
                'brand' => 'Massey Ferguson',
                'description' => 'Refurbished hydraulic pump for Massey Ferguson MF-385 tractor.',
                'image_url' => null,
                'specifications' => json_encode(['flow_rate' => '45L/min', 'pressure' => '200 bar']),
            ],
            [
                'title' => 'Universal Car Battery 12V 60Ah',
                'part_number' => 'BAT-12-006',
                'category' => 'electrical',
                'condition' => 'new',
                'compatible_makes' => json_encode(['Toyota', 'Honda', 'Nissan', 'Hyundai']),
                'compatible_models' => json_encode(['Corolla', 'Civic', 'Sentra', 'Elantra']),
                'compatible_years' => '2010-2024',
                'compatible_vehicle_types' => json_encode(['car', 'suv', 'van']),
                'stock_quantity' => 25,
                'price' => 85.00,
                'currency' => 'USD',
                'brand' => 'Exide',
                'description' => 'Maintenance-free 12V 60Ah car battery. Fits most sedans and compact SUVs.',
                'image_url' => null,
                'specifications' => json_encode(['voltage' => '12V', 'capacity' => '60Ah', 'CCA' => '540']),
            ],
        ];

        foreach ($parts as $part) {
            // Skip if this part (by part_number) already exists
            $exists = DB::table('vehicle_spare_parts')->where('part_number', $part['part_number'])->exists();
            if ($exists) {
                continue;
            }
            DB::table('vehicle_spare_parts')->insert(array_merge($part, [
                'id' => Str::uuid(),
                'vendor_id' => $vendorId,
                'slug' => Str::slug($part['title']) . '-' . Str::random(6),
                'is_active' => true,
                'approved_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }
}
