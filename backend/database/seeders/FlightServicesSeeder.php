<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Rides\Entities\Airline;
use Modules\Rides\Entities\Airport;
use Modules\Rides\Entities\Flight;
use Modules\Rides\Entities\FlightAncillary;
use Modules\Rides\Entities\FlightFare;
use Modules\Rides\Entities\FlightPriceHistory;
use Modules\Rides\Entities\FlightSeat;
use Modules\Rides\Entities\FlightStatusUpdate;

/**
 * Seeds a complete, believable Flight Services vertical.
 *
 * Idempotent: safe to run repeatedly against a database that already has the
 * six legacy demo flights. It enriches those rows in place, adds a worldwide
 * schedule, fare families, seat maps, ancillaries, a 45-day price calendar,
 * live status rows, and real Flight Services listings + published needs so
 * /needs/flight-services is a working vertical rather than an empty shell.
 */
class FlightServicesSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAirports();
        $this->seedAirlines();
        $this->seedFlights();
        $this->seedAncillaries();
        $this->seedPriceHistory();
        $this->seedNeedListings();
        $this->seedNeedRequests();
    }

    // ── reference data ────────────────────────────────────────────────────

    private function seedAirports(): void
    {
        $airports = [
            // ── Nigerian airports (all mandated) ──────────────────────────────
            // code, icao, name, city, country, cc, timezone, lat, lon, nearby group
            ['LOS', 'DNMM', 'Murtala Muhammed International', 'Lagos', 'Nigeria', 'NG', 'Africa/Lagos', 6.5774, 3.3212, 'los'],
            ['ABV', 'DNAA', 'Nnamdi Azikiwe International', 'Abuja', 'Nigeria', 'NG', 'Africa/Lagos', 9.0068, 7.2632, 'abv'],
            ['KAN', 'DNKN', 'Mallam Aminu Kano International', 'Kano', 'Nigeria', 'NG', 'Africa/Lagos', 12.0476, 8.5246, 'kan'],
            ['PHC', 'DNPO', 'Port Harcourt International', 'Port Harcourt', 'Nigeria', 'NG', 'Africa/Lagos', 5.0154, 6.9495, 'phc'],
            ['ENU', 'DNEN', 'Akanu Ibiam International', 'Enugu', 'Nigeria', 'NG', 'Africa/Lagos', 6.4825, 7.6413, 'enu'],
            ['CBQ', 'DNCA', 'Margaret Ekpo International', 'Calabar', 'Nigeria', 'NG', 'Africa/Lagos', 4.9652, 8.3473, 'cbq'],
            ['MIU', 'DNMI', 'Maiduguri International', 'Maiduguri', 'Nigeria', 'NG', 'Africa/Lagos', 11.8466, 13.0758, 'miu'],
            ['SKO', 'DNSO', 'Sadiq Abubakar III International', 'Sokoto', 'Nigeria', 'NG', 'Africa/Lagos', 12.9152, 5.2147, 'sko'],
            ['YOL', 'DNYO', 'Yola Airport', 'Yola', 'Nigeria', 'NG', 'Africa/Lagos', 9.2576, 12.4294, 'yol'],
            ['QOW', 'DNJB', 'DANJ Airport', 'Jalingo', 'Nigeria', 'NG', 'Africa/Lagos', 8.9011, 11.3658, 'qow'],
            ['BCU', 'DNBC', 'Bauchi Airport', 'Bauchi', 'Nigeria', 'NG', 'Africa/Lagos', 10.4981, 9.8447, 'bcu'],
            ['IBA', 'DNIB', 'Ibadan Airport', 'Ibadan', 'Nigeria', 'NG', 'Africa/Lagos', 7.3607, 3.9762, 'iba'],
            ['BNI', 'DNBN', 'Benin Airport', 'Benin City', 'Nigeria', 'NG', 'Africa/Lagos', 6.3128, 5.5996, 'bni'],
            ['PHB', 'DNIM', 'Sam Mbakwe International Cargo Airport', 'Owerri', 'Nigeria', 'NG', 'Africa/Lagos', 5.4036, 7.2111, 'phb'],
            ['JKR', 'DNJO', 'Dusty Airport', 'Dutse', 'Nigeria', 'NG', 'Africa/Lagos', 11.7653, 9.2944, 'jkr'],
            ['KMF', 'DNKN', 'Kaduna Airport', 'Kaduna', 'Nigeria', 'NG', 'Africa/Lagos', 10.6981, 7.3214, 'kmf'],
            ['MXX', 'DNX', 'Makurdi Air Force Base', 'Makurdi', 'Nigeria', 'NG', 'Africa/Lagos', 7.6811, 8.6214, 'mxx'],
            ['MXJ', 'DNMX', 'Akure Airport', 'Akure', 'Nigeria', 'NG', 'Africa/Lagos', 7.2581, 5.3018, 'mxj'],
            ['IKO', 'DNIL', 'Ikorodu Airstrip', 'Ikorodu', 'Nigeria', 'NG', 'Africa/Lagos', 6.6194, 3.5106, 'los'],

            // ── Middle East ────────────────────────────────────────────────────
            ['JED', 'OEJN', 'King Abdulaziz International', 'Jeddah', 'Saudi Arabia', 'SA', 'Asia/Riyadh', 21.6796, 39.1565, 'jed'],
            ['RUH', 'OERK', 'King Khalid International', 'Riyadh', 'Saudi Arabia', 'SA', 'Asia/Riyadh', 24.9576, 46.6988, 'ruh'],
            ['MED', 'OEMA', 'Prince Mohammad bin Abdulaziz', 'Madinah', 'Saudi Arabia', 'SA', 'Asia/Riyadh', 24.5534, 39.7051, 'med'],
            ['DXB', 'OMDB', 'Dubai International', 'Dubai', 'United Arab Emirates', 'AE', 'Asia/Dubai', 25.2532, 55.3657, 'dxb'],
            ['AUH', 'OMAA', 'Zayed International', 'Abu Dhabi', 'United Arab Emirates', 'AE', 'Asia/Dubai', 24.4330, 54.6511, 'auh'],
            ['DOH', 'OTHH', 'Hamad International', 'Doha', 'Qatar', 'QA', 'Asia/Qatar', 25.2731, 51.6081, 'doh'],
            ['IST', 'LTFM', 'Istanbul Airport', 'Istanbul', 'Turkey', 'TR', 'Europe/Istanbul', 41.2753, 28.7519, 'ist'],
            ['MCT', 'OOMS', 'Muscat International', 'Muscat', 'Oman', 'OM', 'Asia/Muscat', 23.5933, 58.2844, 'mct'],

            // ── South & Southeast Asia ────────────────────────────────────────
            ['BOM', 'VABB', 'Chhatrapati Shivaji Maharaj International', 'Mumbai', 'India', 'IN', 'Asia/Kolkata', 19.0896, 72.8656, 'bom'],
            ['DEL', 'VIDP', 'Indira Gandhi International', 'Delhi', 'India', 'IN', 'Asia/Kolkata', 28.5562, 77.1000, 'del'],
            ['BLR', 'VOBL', 'Kempegowda International', 'Bengaluru', 'India', 'IN', 'Asia/Kolkata', 13.1986, 77.7066, 'blr'],
            ['MAA', 'VOMM', 'Chennai International', 'Chennai', 'India', 'IN', 'Asia/Kolkata', 12.9941, 80.1709, 'maa'],
            ['SIN', 'WSSS', 'Changi', 'Singapore', 'Singapore', 'SG', 'Asia/Singapore', 1.3644, 103.9915, 'sin'],
            ['BKK', 'VTBS', 'Suvarnabhumi', 'Bangkok', 'Thailand', 'TH', 'Asia/Bangkok', 13.6900, 100.7501, 'bkk'],
            ['CGK', 'WIII', 'Soekarno–Hatta International', 'Jakarta', 'Indonesia', 'ID', 'Asia/Jakarta', -6.1256, 106.6559, 'cgk'],

            // ── East Asia ─────────────────────────────────────────────────────
            ['PEK', 'ZBAA', 'Beijing Capital International', 'Beijing', 'China', 'CN', 'Asia/Shanghai', 40.0799, 116.6031, 'pek'],
            ['PVG', 'ZSPD', 'Shanghai Pudong International', 'Shanghai', 'China', 'CN', 'Asia/Shanghai', 31.1443, 121.8083, 'pvg'],
            ['CAN', 'ZGGG', 'Guangzhou Baiyun International', 'Guangzhou', 'China', 'CN', 'Asia/Shanghai', 23.3924, 113.2987, 'can'],
            ['HKG', 'VHHH', 'Hong Kong International', 'Hong Kong, China', 'China', 'HK', 'Asia/Hong_Kong', 22.3080, 113.9185, 'hkg'],
            ['NRT', 'RJAA', 'Narita International', 'Tokyo', 'Japan', 'JP', 'Asia/Tokyo', 35.7720, 140.3929, 'tyo'],
            ['HND', 'RJTT', 'Haneda', 'Tokyo', 'Japan', 'JP', 'Asia/Tokyo', 35.5494, 139.7798, 'tyo'],
            ['KIX', 'RJBB', 'Kansai International', 'Osaka', 'Japan', 'JP', 'Asia/Tokyo', 34.4347, 135.2440, 'kix'],
            ['ICN', 'RKSI', 'Incheon International', 'Seoul', 'South Korea', 'KR', 'Asia/Seoul', 37.4602, 126.4407, 'icn'],

            // ── Europe ────────────────────────────────────────────────────────
            ['LHR', 'EGLL', 'Heathrow', 'London', 'United Kingdom', 'GB', 'Europe/London', 51.4700, -0.4543, 'lon'],
            ['LGW', 'EGKK', 'Gatwick', 'London', 'United Kingdom', 'GB', 'Europe/London', 51.1537, -0.1821, 'lon'],
            ['MAN', 'EGCC', 'Manchester Airport', 'Manchester', 'United Kingdom', 'GB', 'Europe/London', 53.3537, -2.2750, 'man'],
            ['CDG', 'LFPG', 'Charles de Gaulle', 'Paris', 'France', 'FR', 'Europe/Paris', 49.0097, 2.5479, 'par'],
            ['AMS', 'EHAM', 'Schiphol', 'Amsterdam', 'Netherlands', 'NL', 'Europe/Amsterdam', 52.3105, 4.7683, 'ams'],
            ['FRA', 'EDDF', 'Frankfurt Airport', 'Frankfurt', 'Germany', 'DE', 'Europe/Berlin', 50.0379, 8.5622, 'fra'],
            ['MUC', 'EDDM', 'Munich Airport', 'Munich', 'Germany', 'DE', 'Europe/Berlin', 48.3538, 11.7861, 'muc'],
            ['FCO', 'LIRF', 'Leonardo da Vinci–Fiumicino', 'Rome', 'Italy', 'IT', 'Europe/Rome', 41.8003, 12.2389, 'fco'],
            ['MAD', 'LEMD', 'Adolfo Suárez Madrid–Barajas', 'Madrid', 'Spain', 'ES', 'Europe/Madrid', 40.4983, -3.5676, 'mad'],
            ['BCN', 'LEBL', 'Josep Tarradellas Barcelona–El Prat', 'Barcelona', 'Spain', 'ES', 'Europe/Madrid', 41.2974, 2.0833, 'bcn'],

            // ── North America ─────────────────────────────────────────────────
            ['JFK', 'KJFK', 'John F. Kennedy International', 'New York', 'United States', 'US', 'America/New_York', 40.6413, -73.7781, 'nyc'],
            ['EWR', 'KEWR', 'Newark Liberty International', 'New York', 'United States', 'US', 'America/New_York', 40.6895, -74.1745, 'nyc'],
            ['IAD', 'KIAD', 'Washington Dulles International', 'Washington', 'United States', 'US', 'America/New_York', 38.9445, -77.4558, 'iad'],
            ['ATL', 'KATL', 'Hartsfield–Jackson Atlanta International', 'Atlanta', 'United States', 'US', 'America/New_York', 33.6407, -84.4277, 'atl'],
            ['ORD', 'KORD', "O'Hare International", 'Chicago', 'United States', 'US', 'America/Chicago', 41.9742, -87.9073, 'chi'],
            ['LAX', 'KLAX', 'Los Angeles International', 'Los Angeles', 'United States', 'US', 'America/Los_Angeles', 33.9416, -118.4085, 'lax'],
            ['SFO', 'KSFO', 'San Francisco International', 'San Francisco', 'United States', 'US', 'America/Los_Angeles', 37.6213, -122.3790, 'sfo'],
            ['YYZ', 'CYYZ', 'Toronto Pearson International', 'Toronto', 'Canada', 'CA', 'America/Toronto', 43.6777, -79.6248, 'yyz'],
            ['YVR', 'CYVR', 'Vancouver International', 'Vancouver', 'Canada', 'CA', 'America/Vancouver', 49.1939, -123.1844, 'yvr'],

            // ── Africa (beyond Nigeria) ───────────────────────────────────────
            ['ACC', 'DGAA', 'Kotoka International', 'Accra', 'Ghana', 'GH', 'Africa/Accra', 5.6052, -0.1668, 'acc'],
            ['ADD', 'HAAB', 'Bole International', 'Addis Ababa', 'Ethiopia', 'ET', 'Africa/Addis_Ababa', 8.9779, 38.7993, 'add'],
            ['CAI', 'HECA', 'Cairo International', 'Cairo', 'Egypt', 'EG', 'Africa/Cairo', 30.1219, 31.4056, 'cai'],
            ['CMN', 'GMMN', 'Mohammed V International', 'Casablanca', 'Morocco', 'MA', 'Africa/Casablanca', 33.3675, -7.5898, 'cmn'],
            ['CPT', 'FACT', 'Cape Town International', 'Cape Town', 'South Africa', 'ZA', 'Africa/Johannesburg', -33.9648, 18.6017, 'cpt'],
            ['JNB', 'FAOR', 'O. R. Tambo International', 'Johannesburg', 'South Africa', 'ZA', 'Africa/Johannesburg', -26.1367, 28.2410, 'jnb'],
            ['KGL', 'HRYR', 'Kigali International', 'Kigali', 'Rwanda', 'RW', 'Africa/Kigali', -1.9686, 30.1395, 'kgl'],
            ['DKR', 'GOOY', 'Blaise Diagne International', 'Dakar', 'Senegal', 'SN', 'Africa/Dakar', 14.6708, -17.0729, 'dkr'],
            ['EBB', 'HUEN', 'Entebbe International', 'Entebbe', 'Uganda', 'UG', 'Africa/Kampala', 0.0424, 32.4435, 'ebb'],
            ['NBO', 'HKJK', 'Jomo Kenyatta International', 'Nairobi', 'Kenya', 'KE', 'Africa/Nairobi', -1.3192, 36.9278, 'nbo'],

            // ── South America & Oceania ───────────────────────────────────────
            ['GRU', 'SBGR', 'São Paulo–Guarulhos', 'São Paulo', 'Brazil', 'BR', 'America/Sao_Paulo', -23.4356, -46.4731, 'sao'],
            ['SYD', 'YSSY', 'Kingsford Smith', 'Sydney', 'Australia', 'AU', 'Australia/Sydney', -33.9399, 151.1753, 'syd'],
        ];

        foreach ($airports as [$code, $icao, $name, $city, $country, $cc, $tz, $lat, $lon, $group]) {
            Airport::updateOrCreate(['iata_code' => $code], [
                'icao_code' => $icao,
                'name' => $name,
                'city' => $city,
                'country' => $country,
                'country_code' => $cc,
                'timezone' => $tz,
                'latitude' => $lat,
                'longitude' => $lon,
                'nearby_group' => $group,
                'terminals' => ['T1', 'T2'],
                'is_active' => true,
            ]);
        }
    }

    private function seedAirlines(): void
    {
        $airlines = [
            ['EA', 'ENAI', 'EverythingAir', 'United States', 'Star Alliance', 'EverythingNeed Miles', 4.4, false],
            ['SK', 'ENSK', 'SkyLink', 'United States', null, 'SkyLink Rewards', 4.1, false],
            ['BA', 'BAW', 'British Airways', 'United Kingdom', 'oneworld', 'Executive Club', 4.2, false],
            ['AF', 'AFR', 'Air France', 'France', 'SkyTeam', 'Flying Blue', 4.3, false],
            ['KL', 'KLM', 'KLM Royal Dutch Airlines', 'Netherlands', 'SkyTeam', 'Flying Blue', 4.5, false],
            ['LH', 'DLH', 'Lufthansa', 'Germany', 'Star Alliance', 'Miles & More', 4.4, false],
            ['EK', 'UAE', 'Emirates', 'United Arab Emirates', null, 'Skywards', 4.7, false],
            ['QR', 'QTR', 'Qatar Airways', 'Qatar', 'oneworld', 'Privilege Club', 4.8, false],
            ['SQ', 'SIA', 'Singapore Airlines', 'Singapore', 'Star Alliance', 'KrisFlyer', 4.8, false],
            ['CX', 'CPA', 'Cathay Pacific', 'Hong Kong, China', 'oneworld', 'Asia Miles', 4.5, false],
            ['NH', 'ANA', 'All Nippon Airways', 'Japan', 'Star Alliance', 'ANA Mileage Club', 4.6, false],
            ['QF', 'QFA', 'Qantas', 'Australia', 'oneworld', 'Qantas Frequent Flyer', 4.3, false],
            ['ET', 'ETH', 'Ethiopian Airlines', 'Ethiopia', 'Star Alliance', 'ShebaMiles', 4.2, false],
            ['KQ', 'KQA', 'Kenya Airways', 'Kenya', 'SkyTeam', 'Flying Blue', 3.9, false],
            ['FR', 'RYR', 'Ryanair', 'Ireland', null, null, 3.5, true],
            ['U2', 'EZY', 'easyJet', 'United Kingdom', null, null, 3.7, true],
            ['TK', 'THY', 'Turkish Airlines', 'Turkey', 'Star Alliance', 'Miles & Smiles', 4.2, false],
            ['CA', 'CCA', 'Air China', 'China', 'Star Alliance', 'PhoenixMiles', 4.0, false],
            ['KE', 'KAL', 'Korean Air', 'South Korea', 'SkyTeam', 'SKYPASS', 4.2, false],
            ['IB', 'IBE', 'Iberia', 'Spain', 'oneworld', 'Iberia Plus', 3.9, false],
            ['AT', 'RAM', 'Royal Air Maroc', 'Morocco', 'oneworld', 'Safar Flyer', 3.8, false],
            ['SA', 'SAA', 'South African Airways', 'South Africa', 'Star Alliance', 'Voyager', 3.7, false],
            ['AC', 'ACA', 'Air Canada', 'Canada', 'Star Alliance', 'Aeroplan', 4.0, false],
            ['UA', 'UAL', 'United Airlines', 'United States', 'Star Alliance', 'MileagePlus', 4.0, false],
        ];

        foreach ($airlines as [$code, $icao, $name, $country, $alliance, $loyalty, $rating, $lowCost]) {
            Airline::updateOrCreate(['iata_code' => $code], [
                'icao_code' => $icao,
                'name' => $name,
                'country' => $country,
                'alliance' => $alliance,
                'loyalty_programme' => $loyalty,
                'baggage_policy' => [
                    'carry_on_kg' => 7,
                    'checked_kg' => $lowCost ? 0 : 23,
                    'excess_fee_per_kg' => $lowCost ? 12 : 8,
                ],
                'rating' => $rating,
                'is_low_cost' => $lowCost,
                'is_active' => true,
            ]);
        }
    }

    // ── schedules ─────────────────────────────────────────────────────────

    private function seedFlights(): void
    {
        // New scheduled services on top of the six legacy demo flights.
        // [number, airline code, from, to, depart, arrive, minutes, price, days]
        $definitions = [
            ['EN-401', 'EA', 'JFK', 'LHR', '19:30', '07:45', 435, 498, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-402', 'BA', 'LHR', 'JFK', '10:15', '13:25', 490, 525, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-403', 'AF', 'CDG', 'JFK', '13:40', '16:05', 505, 545, [1, 3, 5, 6]],
            ['EN-404', 'KL', 'AMS', 'JFK', '11:20', '14:10', 470, 512, [0, 2, 4, 6]],
            ['EN-405', 'LH', 'FRA', 'ORD', '10:50', '13:35', 525, 578, [0, 1, 3, 5]],
            ['EN-406', 'EA', 'JFK', 'CDG', '21:10', '10:30', 440, 532, [0, 2, 4, 6]],
            ['EN-407', 'EK', 'DXB', 'LHR', '08:25', '13:10', 465, 610, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-408', 'QR', 'DOH', 'SIN', '02:40', '15:20', 460, 585, [1, 3, 5, 6]],
            ['EN-409', 'SQ', 'SIN', 'SYD', '09:45', '19:30', 465, 622, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-410', 'CX', 'HKG', 'NRT', '09:05', '14:20', 255, 342, [0, 2, 4, 5]],
            ['EN-411', 'NH', 'HND', 'LAX', '17:00', '10:45', 585, 712, [1, 3, 5, 6]],
            ['EN-412', 'QF', 'SYD', 'LAX', '11:30', '06:20', 830, 890, [0, 2, 4, 6]],
            ['EN-413', 'ET', 'ACC', 'NBO', '12:15', '19:05', 290, 288, [1, 3, 5]],
            ['EN-414', 'KQ', 'NBO', 'JNB', '08:40', '11:55', 255, 265, [0, 2, 4, 6]],
            ['EN-415', 'ET', 'LOS', 'ACC', '14:20', '14:55', 95, 148, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-416', 'EA', 'JFK', 'GRU', '22:05', '09:40', 575, 685, [2, 4, 6]],
            ['EN-417', 'EA', 'YYZ', 'LHR', '20:30', '08:20', 410, 470, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-418', 'FR', 'LGW', 'CDG', '06:10', '08:35', 85, 62, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-419', 'U2', 'STN', 'AMS', '07:25', '09:40', 75, 58, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-420', 'EA', 'LHR', 'DXB', '22:15', '09:05', 410, 545, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-421', 'EA', 'SFO', 'HND', '11:50', '15:30', 640, 735, [1, 3, 5]],
            ['EN-422', 'SK', 'LAX', 'SFO', '07:00', '08:20', 80, 79, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-423', 'SK', 'SFO', 'LAX', '18:30', '19:55', 85, 84, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-424', 'EA', 'ORD', 'LHR', '18:45', '08:15', 510, 535, [0, 2, 4, 6]],
            ['EN-425', 'EA', 'MIA', 'GRU', '21:40', '08:05', 505, 598, [1, 3, 5, 6]],
            ['EN-426', 'EA', 'JFK', 'LAX', '08:00', '11:20', 380, 239, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-427', 'EA', 'LAX', 'JFK', '12:30', '21:00', 330, 229, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-428', 'EA', 'DEN', 'ORD', '06:45', '10:05', 140, 109, [0, 1, 2, 3, 4, 5, 6]],

            // ── Nigerian domestic routes ──────────────────────────────────────
            ['EN-501', 'EA', 'LOS', 'ABV', '07:30', '08:35', 65, 85, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-502', 'EA', 'ABV', 'LOS', '17:15', '18:20', 65, 85, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-503', 'EA', 'LOS', 'PHC', '09:00', '10:05', 65, 78, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-504', 'EA', 'PHC', 'LOS', '18:30', '19:35', 65, 78, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-505', 'EA', 'ABV', 'KAN', '11:20', '12:15', 55, 72, [1, 3, 5]],
            ['EN-506', 'EA', 'KAN', 'ABV', '15:40', '16:35', 55, 72, [1, 3, 5]],
            ['EN-507', 'EA', 'LOS', 'ENU', '13:10', '14:05', 55, 68, [2, 4, 6]],
            ['EN-508', 'EA', 'ENU', 'LOS', '16:20', '17:15', 55, 68, [2, 4, 6]],
            ['EN-509', 'EA', 'LOS', 'BNI', '08:15', '09:05', 50, 55, [0, 2, 4, 6]],
            ['EN-510', 'EA', 'BNI', 'LOS', '17:50', '18:40', 50, 55, [0, 2, 4, 6]],
            ['EN-511', 'EA', 'ABV', 'PHC', '14:00', '15:05', 65, 80, [1, 3, 5]],
            ['EN-512', 'EA', 'PHC', 'ABV', '09:30', '10:35', 65, 80, [1, 3, 5]],
            ['EN-513', 'EA', 'KAN', 'SKO', '10:00', '10:55', 55, 60, [2, 4, 6]],
            ['EN-514', 'EA', 'SKO', 'KAN', '16:10', '17:05', 55, 60, [2, 4, 6]],
            ['EN-515', 'EA', 'ABV', 'YOL', '12:30', '13:25', 55, 62, [0, 3, 5]],
            ['EN-516', 'EA', 'YOL', 'ABV', '14:10', '15:05', 55, 62, [0, 3, 5]],
            ['EN-517', 'EA', 'LOS', 'MIU', '06:45', '09:05', 140, 145, [1, 4]],
            ['EN-518', 'EA', 'MIU', 'LOS', '17:00', '19:20', 140, 145, [1, 4]],
            ['EN-519', 'EA', 'ABV', 'BCU', '08:30', '09:25', 55, 58, [2, 5]],
            ['EN-520', 'EA', 'BCU', 'ABV', '16:30', '17:25', 55, 58, [2, 5]],
            ['EN-521', 'EA', 'PHC', 'CBQ', '11:00', '11:35', 35, 42, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-522', 'EA', 'CBQ', 'PHC', '15:00', '15:35', 35, 42, [0, 1, 2, 3, 4, 5, 6]],

            // ── Nigeria ↔ West Africa ─────────────────────────────────────────
            ['EN-530', 'ET', 'LOS', 'ACC', '14:20', '14:55', 95, 148, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-531', 'ET', 'ACC', 'LOS', '16:10', '16:45', 95, 148, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-532', 'ET', 'LOS', 'DKR', '23:15', '03:40', 325, 295, [2, 5]],
            ['EN-533', 'ET', 'DKR', 'LOS', '05:30', '09:55', 325, 295, [3, 6]],

            // ── Nigeria ↔ East Africa ─────────────────────────────────────────
            ['EN-540', 'ET', 'LOS', 'ADD', '13:05', '20:30', 325, 385, [1, 4]],
            ['EN-541', 'ET', 'ADD', 'LOS', '08:15', '15:40', 325, 385, [2, 5]],
            ['EN-542', 'KQ', 'LOS', 'NBO', '11:45', '15:50', 245, 285, [0, 2, 5]],
            ['EN-543', 'KQ', 'NBO', 'LOS', '09:20', '13:25', 245, 285, [1, 3, 6]],

            // ── Nigeria ↔ Southern Africa ────────────────────────────────────
            ['EN-550', 'EA', 'LOS', 'JNB', '23:30', '03:50', 320, 365, [1, 3, 5]],
            ['EN-551', 'EA', 'JNB', 'LOS', '06:20', '10:40', 320, 365, [2, 4, 6]],
            ['EN-552', 'EA', 'ABV', 'JNB', '22:15', '02:35', 320, 355, [2, 5]],
            ['EN-553', 'EA', 'JNB', 'ABV', '05:10', '09:30', 320, 355, [3, 6]],

            // ── Nigeria ↔ Middle East ─────────────────────────────────────────
            ['EN-560', 'EK', 'LOS', 'DXB', '23:45', '09:15', 450, 520, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-561', 'EK', 'DXB', 'LOS', '07:40', '13:10', 450, 520, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-562', 'QR', 'ABV', 'DOH', '01:50', '09:20', 450, 510, [0, 2, 4, 6]],
            ['EN-563', 'QR', 'DOH', 'ABV', '14:25', '21:55', 450, 510, [1, 3, 5]],
            ['EN-564', 'ET', 'LOS', 'JED', '22:30', '03:45', 315, 410, [1, 3, 5]],
            ['EN-565', 'ET', 'JED', 'LOS', '05:15', '10:30', 315, 410, [2, 4, 6]],

            // ── Nigeria ↔ Europe ──────────────────────────────────────────────
            ['EN-570', 'BA', 'LOS', 'LHR', '23:55', '06:25', 390, 480, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-571', 'BA', 'LHR', 'LOS', '09:30', '16:00', 390, 480, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-572', 'AF', 'LOS', 'CDG', '23:40', '06:15', 375, 465, [1, 3, 5]],
            ['EN-573', 'AF', 'CDG', 'LOS', '10:55', '17:30', 375, 465, [2, 4, 6]],
            ['EN-574', 'LH', 'ABV', 'FRA', '23:35', '06:10', 395, 485, [2, 5]],
            ['EN-575', 'LH', 'FRA', 'ABV', '11:20', '17:55', 395, 485, [3, 6]],

            // ── Nigeria ↔ North America (via Europe / via Middle East) ───────
            ['EN-580', 'EA', 'LOS', 'JFK', '08:30', '18:45', 555, 675, [0, 2, 4, 6]],
            ['EN-581', 'EA', 'JFK', 'LOS', '20:15', '06:30', 555, 675, [1, 3, 5]],

            // ── Additional international routes with new airports ─────────────
            ['EN-601', 'EK', 'DXB', 'AUH', '08:00', '08:40', 40, 68, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-602', 'QR', 'DOH', 'MCT', '09:15', '10:35', 80, 95, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-603', 'TK', 'IST', 'DXB', '10:30', '15:45', 315, 320, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-604', 'SQ', 'SIN', 'BKK', '08:20', '09:45', 85, 115, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-605', 'SQ', 'SIN', 'CGK', '07:10', '07:55', 105, 95, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-606', 'EK', 'DXB', 'BOM', '04:30', '09:00', 180, 185, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-607', 'EK', 'DXB', 'DEL', '04:20', '08:55', 205, 195, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-608', 'QR', 'DOH', 'BLR', '08:25', '14:35', 250, 260, [1, 3, 5]],
            ['EN-609', 'QR', 'DOH', 'MAA', '09:10', '15:30', 265, 250, [2, 4, 6]],
            ['EN-610', 'CA', 'PEK', 'PVG', '09:00', '11:20', 140, 185, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-611', 'CA', 'PVG', 'PEK', '13:30', '15:50', 140, 185, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-612', 'CX', 'HKG', 'CAN', '07:45', '08:45', 60, 85, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-613', 'NH', 'HND', 'KIX', '07:30', '08:45', 75, 98, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-614', 'KE', 'ICN', 'PEK', '09:20', '10:35', 135, 145, [1, 3, 5]],
            ['EN-615', 'EK', 'DXB', 'RUH', '06:00', '07:05', 125, 125, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-616', 'EK', 'DXB', 'JED', '06:30', '08:20', 170, 145, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-617', 'TK', 'IST', 'RUH', '10:15', '13:40', 265, 275, [2, 4, 6]],
            ['EN-618', 'LH', 'FRA', 'MUC', '07:00', '08:05', 65, 85, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-619', 'LH', 'MUC', 'FCO', '09:10', '10:55', 105, 115, [1, 3, 5]],
            ['EN-620', 'IB', 'MAD', 'BCN', '07:30', '08:40', 70, 65, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-621', 'BA', 'LHR', 'MAN', '07:00', '08:05', 65, 72, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-622', 'ET', 'ADD', 'CAI', '10:30', '13:10', 220, 225, [1, 3, 5]],
            ['EN-623', 'ET', 'ADD', 'JNB', '08:50', '11:20', 270, 310, [0, 2, 4, 6]],
            ['EN-624', 'ET', 'ADD', 'KGL', '12:15', '13:35', 80, 105, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-625', 'ET', 'ADD', 'EBB', '09:40', '11:05', 85, 95, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-626', 'AT', 'CMN', 'DKR', '08:00', '09:00', 60, 75, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-627', 'SA', 'JNB', 'CPT', '06:00', '08:05', 125, 125, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-628', 'AC', 'YYZ', 'YVR', '09:00', '11:15', 315, 285, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-629', 'UA', 'IAD', 'ATL', '07:30', '09:30', 120, 115, [0, 1, 2, 3, 4, 5, 6]],
            ['EN-630', 'UA', 'ATL', 'IAD', '11:00', '13:00', 120, 115, [0, 1, 2, 3, 4, 5, 6]],
        ];

        foreach ($definitions as [$number, $airlineCode, $from, $to, $depart, $arrive, $minutes, $price, $days]) {
            $airline = Airline::where('iata_code', $airlineCode)->first();
            $origin = Airport::where('iata_code', $from)->first();
            $destination = Airport::where('iata_code', $to)->first();

            Flight::updateOrCreate(['flight_number' => $number], [
                'airline' => $airline?->name ?? 'EverythingAir',
                'airline_code' => $airlineCode,
                'airline_id' => $airline?->id,
                'origin_city' => $origin?->city ?? $from,
                'origin_code' => $from,
                'destination_city' => $destination?->city ?? $to,
                'destination_code' => $to,
                'origin_airport_id' => $origin?->id,
                'destination_airport_id' => $destination?->id,
                'departure_time' => $depart,
                'arrival_time' => $arrive,
                'duration_minutes' => $minutes,
                'price' => $price,
                'seats_total' => 180,
                'seats_available' => 180,
                'days_of_week' => $days,
                'is_active' => true,
            ]);
        }

        // Enrich every flight (legacy + new) with modern retailing data.
        foreach (Flight::query()->get() as $flight) {
            $this->enrichFlight($flight);
        }
    }

    private function enrichFlight(Flight $flight): void
    {
        $longHaul = $flight->duration_minutes >= 360;
        $airline = Airline::where('name', $flight->airline)
            ->orWhere('iata_code', $flight->airline_code)
            ->first();
        $origin = Airport::where('iata_code', $flight->origin_code)->first();
        $destination = Airport::where('iata_code', $flight->destination_code)->first();

        $flight->update([
            'airline_code' => $flight->airline_code ?: ($airline?->iata_code ?? 'EA'),
            'airline_id' => $flight->airline_id ?: $airline?->id,
            'origin_airport_id' => $flight->origin_airport_id ?: $origin?->id,
            'destination_airport_id' => $flight->destination_airport_id ?: $destination?->id,
            'aircraft_type' => $flight->aircraft_type ?: ($longHaul ? 'Boeing 787-9' : 'Airbus A320neo'),
            'aircraft_registration' => $flight->aircraft_registration ?: 'EN-'.strtoupper(substr(md5($flight->flight_number), 0, 4)),
            'stops' => $flight->stops ?? 0,
            'via_airports' => $flight->via_airports ?? [],
            'origin_terminal' => $flight->origin_terminal ?: 'T1',
            'destination_terminal' => $flight->destination_terminal ?: 'T2',
            'gate' => $flight->gate ?: 'A'.(abs(crc32($flight->flight_number)) % 20 + 1),
            'baggage_belt' => $flight->baggage_belt ?: (string) (abs(crc32($flight->origin_code)) % 12 + 1),
            'cabin_classes' => FlightFare::CABINS,
            'amenities' => ['Wi-Fi', 'USB power', 'In-seat entertainment', 'Complimentary drinks'],
            'carrier_alliance' => $airline?->alliance,
            'operated_by' => $airline?->name ?? $flight->airline,
            'codeshare' => [],
            'checked_baggage_kg' => $longHaul ? 23 : 20,
            'carry_on_kg' => 7,
            'meals_included' => $longHaul,
            'wifi_available' => true,
            'entertainment' => $longHaul,
            'power_outlets' => true,
            'carbon_kg' => round($flight->duration_minutes * 1.45, 1),
            'on_time_percentage' => 72 + (abs(crc32($flight->flight_number)) % 25),
            'taxes' => round((float) $flight->price * 0.14, 2),
            'currency' => 'USD',
            'refundable' => false,
            'changeable' => true,
            'change_fee' => 35,
            'miles_earn_rate' => 1.0,
            'status' => 'scheduled',
            'check_in_opens_hours' => 24,
            'valid_from' => now()->subMonths(2)->toDateString(),
            'valid_until' => now()->addMonths(14)->toDateString(),
            'distance_km' => (int) round($flight->duration_minutes * 13.5),
        ]);

        $this->seedFares($flight->fresh());
        $this->seedSeats($flight->fresh());

        FlightStatusUpdate::updateOrCreate([
            'flight_id' => $flight->id,
            'travel_date' => now()->toDateString(),
        ], [
            'status' => FlightStatusUpdate::STATUS_SCHEDULED,
            'gate' => $flight->gate,
            'terminal' => $flight->origin_terminal,
            'baggage_belt' => $flight->baggage_belt,
            'scheduled_departure' => Carbon::today()->setTime(
                (int) $flight->departure_time->format('H'),
                (int) $flight->departure_time->format('i')
            ),
            'delay_minutes' => 0,
            'message' => 'On time',
        ]);
    }

    private function seedFares(Flight $flight): void
    {
        $base = (float) $flight->price;
        $tax = round($base * 0.14, 2);

        $families = [
            ['BASIC', 'Basic', 'economy', 1.00, 0, false, false, false, false, 0, 0, 1.0],
            ['STANDARD', 'Standard', 'economy', 1.18, 23, true, true, false, false, 35, 45, 1.0],
            ['FLEX', 'Flex', 'economy', 1.45, 23, true, true, true, true, 0, 0, 1.25],
            ['PREMIUM', 'Premium Economy', 'premium_economy', 1.95, 32, true, true, true, true, 0, 0, 1.5],
            ['BUSINESS', 'Business', 'business', 2.95, 32, true, true, true, true, 0, 0, 2.0],
            ['FIRST', 'First', 'first', 4.20, 40, true, true, true, true, 0, 0, 2.5],
        ];

        foreach ($families as [$code, $name, $cabin, $multiplier, $baggage, $seat, $meal, $refundable, $changeable, $changeFee, $cancelFee, $miles]) {
            $fareBase = round($base * $multiplier, 2);

            FlightFare::updateOrCreate(
                ['flight_id' => $flight->id, 'code' => $code],
                [
                    'name' => $name,
                    'cabin_class' => $cabin,
                    'description' => "{$name} fare on {$flight->flight_number} with {$baggage} kg checked baggage.",
                    'base_price' => $fareBase,
                    'taxes' => $tax,
                    'total_price' => round($fareBase + $tax, 2),
                    'currency' => 'USD',
                    'checked_baggage_kg' => $baggage,
                    'carry_on_kg' => 7,
                    'seat_selection_included' => $seat,
                    'meal_included' => $meal,
                    'priority_boarding' => in_array($code, ['PREMIUM', 'BUSINESS', 'FIRST'], true),
                    'lounge_access' => in_array($code, ['BUSINESS', 'FIRST'], true),
                    'refundable' => $refundable,
                    'changeable' => $changeable,
                    'change_fee' => $changeFee,
                    'cancellation_fee' => $cancelFee,
                    'miles_multiplier' => $miles,
                    'seats_left' => $code === 'BASIC' ? 40 : 25,
                    'amenities' => ['Wi-Fi', 'In-seat power'],
                    'is_active' => true,
                ]
            );
        }

        // Keep the legacy "from" price aligned with the cheapest family.
        $flight->update(['price' => $base]);
    }

    private function seedSeats(Flight $flight): void
    {
        if (FlightSeat::where('flight_id', $flight->id)->exists()) {
            return;
        }

        $columns = ['A', 'B', 'C', 'D', 'E', 'F'];
        $rows = [];

        for ($row = 1; $row <= 12; $row++) {
            foreach ($columns as $column) {
                $type = in_array($column, ['A', 'F'], true) ? 'window'
                    : (in_array($column, ['C', 'D'], true) ? 'aisle' : 'middle');
                if ($row === 1) {
                    $type = 'extra_legroom';
                }

                $rows[] = [
                    'id' => Str::uuid()->toString(),
                    'flight_id' => $flight->id,
                    'seat_number' => $row.$column,
                    'seat_row' => $row,
                    'seat_column' => $column,
                    'cabin_class' => $row <= 2 ? 'business' : 'economy',
                    'seat_type' => $type,
                    'price' => match ($type) {
                        'extra_legroom' => 24.0,
                        'window' => 9.0,
                        'aisle' => 7.0,
                        default => 0.0,
                    },
                    'currency' => 'USD',
                    'status' => FlightSeat::STATUS_AVAILABLE,
                    'characteristics' => json_encode($type === 'extra_legroom' ? ['Extra legroom', 'Front row'] : []),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('flight_seats')->insertOrIgnore($chunk);
        }
    }

    // ── ancillaries ───────────────────────────────────────────────────────

    private function seedAncillaries(): void
    {
        $items = [
            ['baggage', 'BG20', 'Extra 20 kg checked baggage', 38, 'per_passenger', 3, ['weight_kg' => 20]],
            ['baggage', 'BG32', 'Extra 32 kg checked baggage', 62, 'per_passenger', 2, ['weight_kg' => 32]],
            ['meal', 'MLVEG', 'Vegetarian meal', 14, 'per_passenger', 9, []],
            ['meal', 'MLHAL', 'Halal meal', 14, 'per_passenger', 9, []],
            ['meal', 'MLKOS', 'Kosher meal', 16, 'per_passenger', 9, []],
            ['seat', 'SEATXL', 'Extra legroom seat', 24, 'per_passenger', 1, []],
            ['lounge', 'LNG', 'Airport lounge access', 45, 'per_passenger', 2, ['hours' => 3]],
            ['insurance', 'INSTD', 'Standard travel insurance', 22, 'per_passenger', 1, []],
            ['insurance', 'INSPLUS', 'Comprehensive travel insurance', 48, 'per_passenger', 1, ['medical' => true, 'cancellation' => true]],
            ['wifi', 'WIFI', 'Full-flight Wi-Fi', 12, 'per_segment', 1, []],
            ['priority', 'PRIO', 'Priority boarding', 11, 'per_passenger', 1, []],
            ['fast_track', 'FAST', 'Fast-track security', 18, 'per_passenger', 1, []],
            ['transfer', 'TRF', 'Airport private transfer', 65, 'per_booking', 2, []],
            ['hotel', 'HTL', 'Pre-flight hotel night', 120, 'per_night', 5, []],
            ['car', 'CAR', 'Destination car rental', 79, 'per_day', 14, []],
            ['pet', 'PET', 'Pet in cabin', 95, 'per_booking', 1, []],
            ['sports', 'SPT', 'Sports equipment', 55, 'per_segment', 2, []],
            ['carbon_offset', 'CO2', 'Carbon offset contribution', 8, 'per_passenger', 1, []],
            ['donation', 'DON', 'Charity donation', 5, 'per_booking', 9, []],
        ];

        foreach ($items as [$type, $code, $name, $price, $unit, $max, $meta]) {
            FlightAncillary::updateOrCreate(['code' => $code], [
                'flight_id' => null,
                'type' => $type,
                'name' => $name,
                'description' => "{$name} — add to your booking at checkout or later from Manage Booking.",
                'price' => $price,
                'currency' => 'USD',
                'unit' => $unit,
                'max_quantity' => $max,
                'metadata' => $meta,
                'is_active' => true,
            ]);
        }
    }

    // ── fare calendar ─────────────────────────────────────────────────────

    private function seedPriceHistory(): void
    {
        $routes = Flight::query()->bookable()
            ->select('origin_code', 'destination_code')
            ->distinct()->get();

        $rows = [];

        foreach ($routes as $route) {
            $lowest = Flight::query()->bookable()
                ->where('origin_code', $route->origin_code)
                ->where('destination_code', $route->destination_code)
                ->with('fares')->get()
                ->map(fn ($f) => $f->fares->min('total_price'))
                ->filter()->min();

            if ($lowest === null) {
                continue;
            }

            for ($offset = 0; $offset < 45; $offset++) {
                $date = Carbon::today()->addDays($offset);
                $weekend = in_array((int) $date->dayOfWeek, [5, 6], true) ? 1.12 : 1.0;
                $lead = $offset < 7 ? 1.08 : ($offset > 30 ? 0.94 : 1.0);
                $wobble = 1 + ((abs(crc32($route->origin_code.$route->destination_code.$offset)) % 13) - 6) / 100;
                $price = round((float) $lowest * $weekend * $lead * $wobble, 2);

                $rows[] = [
                    'id' => Str::uuid()->toString(),
                    'origin' => $route->origin_code,
                    'destination' => $route->destination_code,
                    'travel_date' => $date->toDateString(),
                    'cabin_class' => 'economy',
                    'lowest_price' => $price,
                    'average_price' => round($price * 1.18, 2),
                    'currency' => 'USD',
                    'recorded_on' => now()->toDateString(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('flight_price_history')->insertOrIgnore($chunk);
        }
    }

    // ── Needs vertical content ────────────────────────────────────────────

    private function seedNeedListings(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('need_items')) {
            return;
        }

        $category = DB::table('need_categories')->where('slug', 'flight-services')->first();
        if (! $category) {
            return;
        }

        $items = [
            ['domestic-economy-ticket', 'Domestic Economy Flight Ticket', 129, 'Confirmed economy seat on a scheduled domestic flight. Instant e-ticket, 7 kg carry-on included.', 'fixed'],
            ['flexible-economy-ticket', 'Flexible Economy Ticket', 219, 'Economy fare with free date changes, 23 kg checked baggage and free seat selection.', 'fixed'],
            ['business-class-ticket', 'International Business Class Ticket', 890, 'Lie-flat business class with lounge access, priority boarding, 32 kg baggage and premium dining.', 'fixed'],
            ['first-class-ticket', 'First Class Long-Haul Ticket', 1850, 'First-class suite with chauffeur transfer, spa access and à la carte dining.', 'quote'],
            ['group-travel-booking', 'Group Travel Booking (10+)', 0, 'Coordinated group fares, blocked seating and a dedicated group coordinator.', 'quote'],
            ['private-charter', 'Private Charter Flight', 0, 'On-demand private aircraft charter for any route, any aircraft size.', 'quote'],
            ['multi-city-itinerary', 'Multi-City Itinerary Planning', 65, 'Expert-built multi-city / round-the-world itinerary with fare optimisation.', 'fixed'],
            ['airport-assistance', 'Airport Assistance & Fast Track', 48, 'Meet-and-greet, fast-track security, lounge access and wheelchair assistance.', 'fixed'],
            ['flight-booking-management', 'Manage Booking & Changes', 25, 'Agent-assisted date changes, seat upgrades, baggage add-ons and rebooking.', 'fixed'],
            ['unaccompanied-minor', 'Unaccompanied Minor Service', 75, 'Supervised travel for children with handover at every leg.', 'fixed'],
        ];

        foreach ($items as [$slug, $name, $price, $description, $pricing]) {
            $exists = DB::table('need_items')->where('slug', $slug)->exists();
            if ($exists) {
                continue;
            }

            DB::table('need_items')->insert([
                'id' => Str::uuid()->toString(),
                'category_id' => $category->id,
                'name' => $name,
                'slug' => $slug,
                'description' => $description,
                'price' => $price ?: null,
                'status' => 'published',
                'is_available' => true,
                'published_at' => now(),
                'deliverables' => 'E-ticket / PNR, itinerary and 24/7 support',
                'requirements' => $pricing === 'quote'
                    ? 'Submit a request and a flight specialist will quote your itinerary.'
                    : 'Available for instant booking at the displayed price.',
                'estimated_duration' => 'Instant to 24 hours',
                'cancellation_terms' => 'Subject to the fare rules selected at checkout.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function seedNeedRequests(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('need_requests')) {
            return;
        }

        $category = DB::table('need_categories')->where('slug', 'flight-services')->first();
        $user = DB::table('users')->where('email', 'customer@everythingneed.com')->first()
            ?? DB::table('users')->first();

        if (! $category || ! $user) {
            return;
        }

        $requests = [
            ['NR-FLT-001', 'Business class return: Accra → London → New York', 'Two adults, business class, flexible dates in December, lounge access required.', 'ACC', 'JFK'],
            ['NR-FLT-002', 'Multi-city honeymoon itinerary (4 legs)', 'Paris, Dubai, Singapore and Tokyo over three weeks. Prefer one alliance for miles.', 'CDG', 'NRT'],
            ['NR-FLT-003', 'Group of 18 to a conference in Nairobi', 'Group fare, seats together, 20 kg baggage each, invoice needed for the organisation.', 'LOS', 'NBO'],
        ];

        foreach ($requests as [$number, $title, $description, $origin, $destination]) {
            if (DB::table('need_requests')->where('request_number', $number)->exists()) {
                continue;
            }

            DB::table('need_requests')->insert([
                'id' => Str::uuid()->toString(),
                'user_id' => $user->id,
                'category_id' => $category->id,
                'request_number' => $number,
                'title' => $title,
                'description' => $description,
                'subcategory' => 'flight-services',
                'status' => 'published',
                'visibility' => 'public',
                'currency' => 'USD',
                'pricing_basis' => 'quote',
                'location' => "{$origin} → {$destination}",
                'is_remote' => true,
                'is_asap' => false,
                'answers' => json_encode([
                    'trip_type' => 'Return',
                    'origin_airport' => $origin,
                    'destination_airport' => $destination,
                    'cabin_class' => 'Business',
                    'adults' => 2,
                ]),
                'form_schema_version' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
