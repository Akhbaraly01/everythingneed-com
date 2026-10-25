<?php

namespace Tests\Feature\Rides;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * NEEDS-006A (D1): the Custom Transport Request page submits an address-only
 * quote request (no coordinates, because dispatch finds the provider and
 * quotes the price). Before this plan that payload was always rejected with
 * a 422 because requestRide() required lat/lng/ride_type.
 */
class TransportCustomRequestTest extends TestCase
{
    private function quotePayload(array $over = []): array
    {
        return array_merge([
            'pickup_address' => '15 Ring Road, East Legon',
            'dropoff_address' => 'Kotoka International Airport, Terminal 3',
            'vehicle_type' => 'SUV',
            'description' => 'Two adults, three suitcases, flight at 21:00.',
            'scheduled_date' => now()->addDay()->toDateString(),
        ], $over);
    }

    public function test_address_only_quote_request_is_accepted_and_persisted(): void
    {
        $this->actingAsUser();

        $res = $this->postJson('/api/transport/requests', $this->quotePayload());

        $res->assertStatus(201)
            ->assertJsonPath('data.status', 'requested')
            ->assertJsonPath('data.pickup_address', '15 Ring Road, East Legon')
            ->assertJsonPath('data.dropoff_address', 'Kotoka International Airport, Terminal 3')
            ->assertJsonPath('data.vehicle_type', 'SUV')
            ->assertJsonPath('data.description', 'Two adults, three suitcases, flight at 21:00.')
            ->assertJsonPath('data.pickup_lat', null)
            ->assertJsonPath('data.dropoff_lat', null);

        $row = DB::table('rides')->find($res->json('data.id'));
        $this->assertSame('SUV', $row->vehicle_type);
        $this->assertNotNull($row->scheduled_for, 'scheduled_date must map onto scheduled_for');
    }

    public function test_partial_coordinates_still_fail_coordinate_mode(): void
    {
        $this->actingAsUser();

        // One coordinate key switches the endpoint into geocoded mode, where
        // the remaining coordinate fields are mandatory - partial geocoding
        // must never produce a half-located ride.
        $this->postJson('/api/transport/requests', $this->quotePayload([
            'pickup_lat' => 5.6037,
        ]))->assertStatus(422)->assertJsonValidationErrors(['dropoff_lat', 'dropoff_lng']);
    }

    public function test_coordinate_mode_still_requires_ride_type(): void
    {
        $this->actingAsUser();

        $this->postJson('/api/transport/requests', [
            'pickup_address' => 'A',
            'pickup_lat' => 5.6037,
            'pickup_lng' => -0.1870,
            'dropoff_address' => 'B',
            'dropoff_lat' => 5.6050,
            'dropoff_lng' => -0.1820,
        ])->assertStatus(422)->assertJsonValidationErrors(['ride_type']);
    }

    public function test_addresses_are_required_in_quote_mode(): void
    {
        $this->actingAsUser();

        $this->postJson('/api/transport/requests', $this->quotePayload([
            'pickup_address' => null,
        ]))->assertStatus(422)->assertJsonValidationErrors(['pickup_address']);
    }

    public function test_guest_cannot_submit_a_quote_request(): void
    {
        $this->postJson('/api/transport/requests', $this->quotePayload())->assertStatus(401);
    }
}
