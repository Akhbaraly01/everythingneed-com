<?php

namespace Tests\Feature\Rides;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Rides\Entities\Airline;
use Modules\Rides\Entities\Airport;
use Modules\Rides\Entities\Flight;
use Modules\Rides\Entities\FlightAncillary;
use Modules\Rides\Entities\FlightFare;
use Modules\Rides\Entities\FlightOrder;
use Modules\Rides\Entities\FlightPriceHistory;
use Modules\Rides\Entities\FlightRefund;
use Modules\Rides\Entities\FlightSeat;
use Tests\TestCase;

/**
 * End-to-end coverage for the modern Flight Services vertical.
 *
 * Exercises the discovery API, the PNR order lifecycle (checkout → payment →
 * seats → extras → check-in → boarding pass → cancellation/refund), price
 * alerts, waitlists, loyalty, the admin console and the Freight → Flight
 * taxonomy repair.
 */
class FlightServicesTest extends TestCase
{
    use RefreshDatabase;

    private Flight $flight;
    private FlightFare $fare;
    private FlightSeat $seat;
    private FlightAncillary $ancillary;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedInventory();
    }

    private function seedInventory(): void
    {
        Airport::create(['iata_code' => 'JFK', 'name' => 'John F. Kennedy International', 'city' => 'New York', 'country' => 'United States', 'nearby_group' => 'nyc']);
        Airport::create(['iata_code' => 'LGA', 'name' => 'LaGuardia', 'city' => 'New York', 'country' => 'United States', 'nearby_group' => 'nyc']);
        Airport::create(['iata_code' => 'LHR', 'name' => 'Heathrow', 'city' => 'London', 'country' => 'United Kingdom', 'nearby_group' => 'lon']);

        $airline = Airline::create(['iata_code' => 'EA', 'name' => 'EverythingAir', 'alliance' => 'Star Alliance']);

        $this->flight = Flight::create([
            'flight_number' => 'EN-TEST',
            'airline' => 'EverythingAir',
            'airline_code' => 'EA',
            'airline_id' => $airline->id,
            'origin_city' => 'New York',
            'origin_code' => 'JFK',
            'destination_city' => 'London',
            'destination_code' => 'LHR',
            'departure_time' => '09:30',
            'arrival_time' => '14:45',
            'duration_minutes' => 375,
            'price' => 420.00,
            'seats_total' => 50,
            'seats_available' => 50,
            'days_of_week' => [0, 1, 2, 3, 4, 5, 6],
            'aircraft_type' => 'Boeing 787-9',
            'origin_terminal' => 'T1',
            'gate' => 'A4',
            'checked_baggage_kg' => 23,
            'wifi_available' => true,
            'on_time_percentage' => 88,
            'check_in_opens_hours' => 72,
            'valid_from' => now()->subMonth()->toDateString(),
            'valid_until' => now()->addYear()->toDateString(),
            'status' => 'scheduled',
        ]);

        $this->fare = FlightFare::create([
            'flight_id' => $this->flight->id,
            'code' => 'BASIC',
            'name' => 'Basic',
            'cabin_class' => FlightFare::CABIN_ECONOMY,
            'base_price' => 400,
            'taxes' => 56,
            'total_price' => 456,
            'checked_baggage_kg' => 0,
            'seats_left' => 30,
            'refundable' => false,
            'changeable' => true,
            'change_fee' => 35,
            'cancellation_fee' => 0,
            'is_active' => true,
        ]);

        $this->seat = FlightSeat::create([
            'flight_id' => $this->flight->id,
            'seat_number' => '4A',
            'seat_row' => 4,
            'seat_column' => 'A',
            'seat_type' => 'window',
            'price' => 9,
            'status' => FlightSeat::STATUS_AVAILABLE,
        ]);

        $this->ancillary = FlightAncillary::create([
            'flight_id' => null,
            'type' => 'baggage',
            'code' => 'BG20',
            'name' => 'Extra 20 kg baggage',
            'price' => 38,
            'unit' => 'per_passenger',
            'max_quantity' => 3,
            'is_active' => true,
        ]);

        for ($i = 0; $i < 10; $i++) {
            FlightPriceHistory::create([
                'origin' => 'JFK',
                'destination' => 'LHR',
                'travel_date' => now()->addDays($i + 1)->toDateString(),
                'cabin_class' => 'economy',
                'lowest_price' => 420 + ($i * 7),
                'average_price' => 470 + ($i * 7),
                'currency' => 'USD',
                'recorded_on' => now()->toDateString(),
            ]);
        }
    }

    private function tomorrow(): string
    {
        return now()->addDay()->toDateString();
    }

    private function customer(): User
    {
        return User::factory()->create();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        UserRole::create(['user_id' => $user->id, 'role' => 'super_admin']);

        return $user;
    }

    private function checkoutPayload(array $overrides = []): array
    {
        return array_merge([
            'trip_type' => 'one_way',
            'contact_email' => 'traveller@example.com',
            'contact_phone' => '+15551234567',
            'segments' => [[
                'flight_id' => $this->flight->id,
                'fare_id' => $this->fare->id,
                'travel_date' => $this->tomorrow(),
            ]],
            'passengers' => [
                [
                    'passenger_type' => 'adult',
                    'title' => 'Ms',
                    'first_name' => 'Ama',
                    'last_name' => 'Serwaa',
                    'passport_number' => 'A1234567',
                ],
            ],
        ], $overrides);
    }

    // ── discovery ─────────────────────────────────────────────────────────

    public function test_reference_data_and_airport_autocomplete_are_public(): void
    {
        $this->getJson('/api/flight-services/reference-data')
            ->assertOk()
            ->assertJsonCount(3, 'data.airports')
            ->assertJsonCount(4, 'data.cabin_classes');

        $this->getJson('/api/flight-services/airports?q=lon')
            ->assertOk()
            ->assertJsonPath('data.0.iata_code', 'LHR');
    }

    public function test_search_supports_cabin_sort_nearby_airports_and_fare_families(): void
    {
        $response = $this->getJson('/api/flight-services/search?'.http_build_query([
            'origin' => 'JFK',
            'destination' => 'LHR',
            'depart_date' => $this->tomorrow(),
            'adults' => 2,
            'children' => 1,
            'cabin_class' => 'economy',
            'sort' => 'cheapest',
            'nearby_airports' => 1,
        ]))->assertOk();

        $this->assertSame('one_way', $response->json('data.trip_type'));
        $this->assertSame(3, $response->json('data.seat_count'));
        $this->assertSame('EN-TEST', $response->json('data.legs.0.flights.0.flight_number'));
        // 2 adults at full fare + 1 child at 75%
        $this->assertEqualsWithDelta(456 * 2 + 456 * 0.75, (float) $response->json('data.legs.0.flights.0.total_price'), 0.01);
        $this->assertNotEmpty($response->json('data.legs.0.flights.0.fare.conditions.baggage'));
        $this->assertNotEmpty($response->json('data.legs.0.flights.0.fare_families'));

        // Nearby-airport expansion: a JFK-area airport is accepted via group.
        $this->getJson('/api/flight-services/search?'.http_build_query([
            'origin' => 'LGA',
            'destination' => 'LHR',
            'depart_date' => $this->tomorrow(),
            'nearby_airports' => 1,
        ]))->assertOk()->assertJsonPath('data.legs.0.flights.0.flight_number', 'EN-TEST');
    }

    public function test_fare_calendar_insights_detail_seat_map_and_status(): void
    {
        $this->getJson('/api/flight-services/fare-calendar?origin=JFK&destination=LHR')
            ->assertOk()
            ->assertJsonCount(30, 'data.days');

        $this->getJson('/api/flight-services/insights?origin=JFK&destination=LHR')
            ->assertOk()
            ->assertJsonStructure(['data' => ['current_price', 'typical_price', 'recommendation', 'confidence', 'history']]);

        $this->getJson("/api/flight-services/flights/{$this->flight->id}")
            ->assertOk()
            ->assertJsonPath('data.flight_number', 'EN-TEST')
            ->assertJsonCount(1, 'data.fare_families')
            ->assertJsonStructure(['data' => ['seat_map', 'ancillaries', 'status', 'airline_profile']]);

        $this->getJson("/api/flight-services/flights/{$this->flight->id}/seat-map")
            ->assertOk()
            ->assertJsonPath('data.cabins.0.cabins.economy.0.number', '4A');

        $this->getJson('/api/flight-services/flight-status?flight_number=EN-TEST')
            ->assertOk()
            ->assertJsonPath('data.0.status.code', 'scheduled');
    }

    // ── PNR lifecycle ─────────────────────────────────────────────────────

    public function test_full_order_lifecycle_from_checkout_to_boarding_pass(): void
    {
        $user = $this->customer();

        $order = $this->actingAs($user)->postJson('/api/flight-services/orders', $this->checkoutPayload([
            'seats' => [['segment_index' => 0, 'passenger_index' => 0, 'seat_id' => $this->seat->id]],
            'ancillaries' => [['ancillary_id' => $this->ancillary->id, 'passenger_index' => 0, 'quantity' => 1]],
            'promo_code' => 'FLY10',
        ]))->assertCreated();

        $pnr = $order->json('data.pnr');
        $this->assertNotEmpty($pnr);
        $this->assertSame('pending', $order->json('data.status'));
        $this->assertSame(49, $this->flight->fresh()->seats_available);
        $this->assertSame(29, $this->fare->fresh()->seats_left);
        $this->assertSame('occupied', $this->seat->fresh()->status);
        $this->assertSame('4A', $order->json('data.passengers.0.seat_number'));

        // 400 + 56 + 9 seat + 38 baggage = 503, minus 10% promo = 452.70
        $this->assertEqualsWithDelta(452.70, (float) $order->json('data.total_amount'), 0.01);

        $this->actingAs($user)->postJson("/api/flight-services/orders/{$pnr}/confirm", [
            'payment_method' => 'card',
        ])->assertOk()->assertJsonPath('data.status', 'ticketed');

        $this->assertDatabaseHas('bookings', [
            'user_id' => $user->id,
            'service_type' => 'flight',
            'status' => 'confirmed',
        ]);
        $this->assertGreaterThan(0, FlightOrder::where('pnr', $pnr)->first()->miles_earned);

        $this->actingAs($user)->postJson("/api/flight-services/orders/{$pnr}/check-in", [])
            ->assertOk()->assertJsonPath('data.status', 'checked_in');

        $this->actingAs($user)->getJson("/api/flight-services/orders/{$pnr}/boarding-passes")
            ->assertOk()
            ->assertJsonPath('data.0.passenger', 'Ms Ama Serwaa')
            ->assertJsonPath('data.0.seat', '4A')
            ->assertJsonPath('data.0.pnr', $pnr);

        $this->actingAs($user)->getJson('/api/flight-services/orders')
            ->assertOk()->assertJsonPath('meta.total', 1);

        // Guest lookup by PNR + email works without an account.
        $this->postJson('/api/flight-services/manage/lookup', [
            'pnr' => $pnr,
            'email' => 'traveller@example.com',
        ])->assertOk()->assertJsonPath('data.pnr', $pnr);
    }

    public function test_cancellation_generates_refund_and_restores_inventory(): void
    {
        $user = $this->customer();

        $pnr = $this->actingAs($user)->postJson('/api/flight-services/orders', $this->checkoutPayload())
            ->assertCreated()->json('data.pnr');

        $this->actingAs($user)->postJson("/api/flight-services/orders/{$pnr}/confirm")->assertOk();

        $cancel = $this->actingAs($user)->postJson("/api/flight-services/orders/{$pnr}/cancel", [
            'reason' => 'Plans changed',
        ])->assertOk();

        $this->assertSame('cancelled', $cancel->json('data.status'));
        $this->assertSame(50, $this->flight->fresh()->seats_available);
        $this->assertSame(30, $this->fare->fresh()->seats_left);
        $this->assertSame(1, FlightRefund::where('order_id', FlightOrder::where('pnr', $pnr)->first()->id)->count());
        // Non-refundable base fare -> only the paid extras are refundable (0 here).
        $this->assertEqualsWithDelta(0, (float) $cancel->json('data.refund_amount'), 0.01);
    }

    public function test_overbooking_and_wrong_operating_day_are_rejected(): void
    {
        $user = $this->customer();
        $this->flight->update(['days_of_week' => [1, 3, 5], 'seats_available' => 1]);

        $this->actingAs($user)->postJson('/api/flight-services/orders', $this->checkoutPayload([
            'passengers' => [
                ['passenger_type' => 'adult', 'first_name' => 'A', 'last_name' => 'One'],
                ['passenger_type' => 'adult', 'first_name' => 'B', 'last_name' => 'Two'],
            ],
        ]))->assertStatus(422);

        $this->assertSame(1, $this->flight->fresh()->seats_available);
        $this->assertSame(0, FlightOrder::count());
    }

    // ── alerts, waitlist, loyalty ─────────────────────────────────────────

    public function test_price_alerts_waitlists_and_loyalty_are_fully_functional(): void
    {
        $user = $this->customer();

        $alert = $this->actingAs($user)->postJson('/api/flight-services/price-alerts', [
            'origin' => 'JFK',
            'destination' => 'LHR',
            'depart_from' => $this->tomorrow(),
            'target_price' => 9999,
            'cabin_class' => 'economy',
        ])->assertCreated();

        $this->actingAs($user)->getJson('/api/flight-services/price-alerts')
            ->assertOk()->assertJsonCount(1, 'data');

        $this->actingAs($user)->putJson('/api/flight-services/price-alerts/'.$alert->json('data.id'), [
            'target_price' => 500,
        ])->assertOk();

        $this->actingAs($this->admin())->postJson('/api/admin/transport/flight-services/price-alerts/evaluate')
            ->assertOk()->assertJsonPath('data.checked', 1);

        $this->actingAs($user)->deleteJson('/api/flight-services/price-alerts/'.$alert->json('data.id'))
            ->assertOk();
        $this->actingAs($user)->getJson('/api/flight-services/price-alerts')
            ->assertOk()->assertJsonCount(0, 'data');

        $this->actingAs($user)->postJson('/api/flight-services/waitlists', [
            'flight_id' => $this->flight->id,
            'travel_date' => $this->tomorrow(),
            'seats' => 1,
        ])->assertCreated();
        $this->actingAs($user)->getJson('/api/flight-services/waitlists')
            ->assertOk()->assertJsonCount(1, 'data');

        $this->actingAs($user)->getJson('/api/flight-services/loyalty')
            ->assertOk()
            ->assertJsonPath('data.tier', 'blue')
            ->assertJsonStructure(['data' => ['miles_balance', 'miles_value', 'next_tier', 'transactions']]);
    }

    // ── admin + taxonomy repair ───────────────────────────────────────────

    public function test_admin_console_and_inventory_management(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->getJson('/api/admin/transport/flight-services/overview')
            ->assertOk()->assertJsonPath('data.flights', 1);

        $this->actingAs($admin)->postJson("/api/admin/transport/flight-services/flights/{$this->flight->id}/seats/generate", [
            'rows' => 3,
            'columns' => ['A', 'B', 'C'],
            'price' => 5,
        ])->assertOk()->assertJsonPath('data.count', 10); // 4A already existed

        $this->actingAs($admin)->postJson("/api/admin/transport/flight-services/flights/{$this->flight->id}/fares", [
            'code' => 'FLEX',
            'name' => 'Flex',
            'cabin_class' => 'business',
            'base_price' => 900,
            'taxes' => 100,
            'refundable' => true,
            'seats_left' => 12,
        ])->assertCreated()->assertJsonPath('data.total_price', 1000);

        $this->actingAs($admin)->postJson("/api/admin/transport/flight-services/flights/{$this->flight->id}/status", [
            'travel_date' => $this->tomorrow(),
            'status' => 'delayed',
            'delay_minutes' => 45,
            'gate' => 'B9',
        ])->assertOk();

        $this->getJson('/api/flight-services/flight-status?flight_number=EN-TEST')
            ->assertOk()->assertJsonPath('data.0.status.code', 'delayed');
    }

    public function test_legacy_freight_url_redirects_to_flight_services(): void
    {
        $this->get('/needs/freight-services')->assertRedirect('/needs/flight-services');
        $this->get('/needs/fright-services')->assertRedirect('/needs/flight-services');
        $this->get('/flight-services')->assertRedirect('/flights');
    }
}
