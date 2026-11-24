<?php

/*
|--------------------------------------------------------------------------
| Ride & Transport Fare Configuration
|--------------------------------------------------------------------------
| Distance-, location-, and service-type-based pricing model inspired by
| Bolt, Uber, Booking.com, and other leading booking platforms.
|
| Every fare is computed server-side from:
|   1. Base fare (call-out charge)
|   2. Distance (per-km rate × haversine KM)
|   3. Duration (per-minute rate × estimated time)
|   4. Service tier multiplier (economy, standard, fast, drop, premium)
|   5. Surge multiplier (demand-based, optional)
|   6. Booking fee (flat platform fee)
|
| The final fare is: max(minimum, (base + distance + duration) * tier * surge + booking_fee)
*/

return [

    /*
    | Core fare components for on-demand passenger rides.
    */
    'base_fare' => env('RIDES_BASE_FARE', 2.50),
    'per_km' => env('RIDES_PER_KM', 1.20),
    'per_minute' => env('RIDES_PER_MINUTE', 0.25),
    'city_speed_kmh' => env('RIDES_CITY_SPEED_KMH', 25),
    'estimate_band' => env('RIDES_ESTIMATE_BAND', 0.15), // ±15% shown to riders
    'currency' => env('RIDES_CURRENCY', 'USD'),
    'booking_fee' => env('RIDES_BOOKING_FEE', 0.50),

    /*
    | Minimum fare per tier — protects against micro-trips.
    */
    'minimum_fare' => env('RIDES_MINIMUM_FARE', 3.00),

    /*
    |--------------------------------------------------------------------------
    | Service Tiers (Ride Types)
    |--------------------------------------------------------------------------
    | Like Bolt/Uber: each tier has its own multiplier, minimum fare,
    | per-km rate override, and description shown to riders.
    |
    | - economy:  affordable everyday rides (1.0x)
    | - standard: comfortable sedan, slightly higher (1.3x)
    | - fast:     quick pickup, priority dispatch (1.6x)
    | - drop:     drop-off only, no waiting, shortest route (0.9x)
    | - premium:  luxury vehicles, top-rated drivers (2.5x)
    */
    'tiers' => [
        'economy' => [
            'multiplier' => 1.0,
            'minimum' => 3.00,
            'per_km' => null,   // null = use global per_km
            'label' => 'Economy',
            'description' => 'Affordable everyday rides',
            'icon' => 'car',
        ],
        'standard' => [
            'multiplier' => 1.3,
            'minimum' => 4.00,
            'per_km' => null,
            'label' => 'Standard',
            'description' => 'Comfortable sedan, reliable service',
            'icon' => 'car',
        ],
        'fast' => [
            'multiplier' => 1.6,
            'minimum' => 5.00,
            'per_km' => 1.50,  // higher per-km for priority dispatch
            'label' => 'Fast',
            'description' => 'Quick pickup, priority dispatch',
            'icon' => 'zap',
        ],
        'drop' => [
            'multiplier' => 0.9,
            'minimum' => 2.50,
            'per_km' => 1.00,
            'label' => 'Drop',
            'description' => 'Drop-off only, shortest route, no waiting',
            'icon' => 'map-pin',
        ],
        'premium' => [
            'multiplier' => 2.5,
            'minimum' => 8.00,
            'per_km' => 2.00,
            'label' => 'Premium',
            'description' => 'Luxury vehicles, top-rated drivers',
            'icon' => 'crown',
        ],
    ],

    /*
    | Backward-compatible multiplier map for legacy code.
    */
    'multipliers' => [
        'economy' => 1.0,
        'comfort' => 1.5,
        'premium' => 2.0,
    ],

    /*
    |--------------------------------------------------------------------------
    | Surge Pricing
    |--------------------------------------------------------------------------
    | Demand-based multiplier applied during peak hours or high-demand zones.
    | 1.0 = no surge. Capped at max_surge to protect riders.
    |
    | Surge is activated when:
    | - Time-based: peak hours (configurable below)
    | - Zone-based: high-demand areas (future: API-driven)
    | - Driver-supply: fewer than threshold available drivers
    */
    'surge' => [
        'enabled' => env('RIDES_SURGE_ENABLED', true),
        'max_surge' => env('RIDES_MAX_SURGE', 2.5),
        'default_surge' => 1.0,
        // Peak hours: 7-9 AM, 5-8 PM (commute), 10 PM-1 AM (nightlife)
        'peak_hours' => [
            ['start' => 7, 'end' => 9],
            ['start' => 17, 'end' => 20],
            ['start' => 22, 'end' => 25], // 25 = 1 AM next day
        ],
        'peak_surge' => 1.3,
        // Low driver supply threshold
        'low_supply_threshold' => env('RIDES_LOW_SUPPLY_THRESHOLD', 5),
        'low_supply_surge' => 1.5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Transport Verticals (server-owned pricing for non-ride transport)
    |--------------------------------------------------------------------------
    | Each vertical has its own rate card. The server computes the price;
    | the client can never set one. Providers can send counter-quotes.
    */
    'verticals' => [
        'passenger-transport' => [
            'base' => 3.00, 'per_km' => 1.20, 'per_hour' => 12.00, 'per_kg' => 0.00, 'minimum' => 3.00,
            'tiers' => ['economy', 'standard', 'fast', 'premium'],
        ],
        'moving-services' => [
            'base' => 35.00, 'per_km' => 0.90, 'per_hour' => 18.00, 'per_kg' => 0.05, 'minimum' => 35.00,
            'tiers' => ['standard', 'fast', 'premium'],
        ],
        'delivery-logistics' => [
            'base' => 5.00, 'per_km' => 0.80, 'per_hour' => 8.00, 'per_kg' => 0.10, 'minimum' => 5.00,
            'tiers' => ['economy', 'standard', 'fast', 'drop'],
        ],
        'vehicle-equipment-hire' => [
            'base' => 40.00, 'per_km' => 0.70, 'per_hour' => 25.00, 'per_kg' => 0.00, 'minimum' => 40.00,
            'tiers' => ['standard', 'premium'],
        ],
        'flight-services' => [
            'base' => 80.00, 'per_km' => 1.10, 'per_hour' => 30.00, 'per_kg' => 0.08, 'minimum' => 80.00,
            'tiers' => ['standard', 'premium'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Flight ticket demo issuance (DEV/TEST ONLY)
    |--------------------------------------------------------------------------
    | The seeded flight inventory has no live GDS behind it. Demo ticket
    | issuance exists so local development and the demo can exercise the
    | full booking workflow. It is NEVER permitted in production: there,
    | confirm() refuses to issue tickets until a real provider contract is
    | in place (FLIGHT_PROVIDER), and the assisted-booking workflow applies.
    |
    | null  = allow only in local/testing environments.
    | true  = force demo issuance (never set in production).
    | false = refuse demo issuance everywhere (assisted-request behaviour).
    */
    'flights' => [
        'demo_ticket_issue' => env('FLIGHT_DEMO_TICKET_ISSUE', null),
        'provider' => env('FLIGHT_PROVIDER', 'assisted'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Delivery Pricing (speed/type-based)
    |--------------------------------------------------------------------------
    | Delivery rates by service speed: same-day, express, standard, economy.
    | Each speed tier has its own base, per-km, and per-kg rates.
    */
    'delivery' => [
        'currency' => env('DELIVERY_CURRENCY', 'USD'),
        'tiers' => [
            'same-day' => [
                'base' => 8.99,
                'per_km' => 1.20,
                'per_kg' => 0.15,
                'minimum' => 8.99,
                'label' => 'Same Day',
                'description' => 'Delivered within hours, same day',
                'max_weight_kg' => 30,
            ],
            'express' => [
                'base' => 6.99,
                'per_km' => 0.95,
                'per_kg' => 0.12,
                'minimum' => 6.99,
                'label' => 'Express',
                'description' => 'Fast delivery, within a few hours',
                'max_weight_kg' => 50,
            ],
            'standard' => [
                'base' => 4.99,
                'per_km' => 0.75,
                'per_kg' => 0.08,
                'minimum' => 4.99,
                'label' => 'Standard',
                'description' => 'Reliable delivery within 24-48 hours',
                'max_weight_kg' => 100,
            ],
            'economy' => [
                'base' => 2.99,
                'per_km' => 0.50,
                'per_kg' => 0.05,
                'minimum' => 2.99,
                'label' => 'Economy',
                'description' => 'Most affordable, 2-5 day delivery',
                'max_weight_kg' => 200,
            ],
        ],
        // Package size factors applied on top of weight
        'size_factors' => [
            'small' => 1.0,    // envelope / small parcel
            'medium' => 1.3,   // medium box
            'large' => 1.6,    // large box / furniture part
            'extra-large' => 2.0, // bulky / pallet
        ],
    ],
];
