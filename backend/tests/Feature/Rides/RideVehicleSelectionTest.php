<?php

namespace Tests\Feature\Rides;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Rides\Entities\Driver;
use Modules\Rides\Entities\Ride;
use Tests\TestCase;

/**
 * The booking page lets a rider pick a vehicle from /api/rides/available.
 * That selection used to be discarded on the server: the ride was created
 * with no driver and no vehicle class, so the rider's choice vanished and
 * no driver could pick the request up. The chosen driver is now bound to
 * the ride and the class is stored with it.
 */
class RideVehicleSelectionTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'pickup_address' => '12 Main St',
            'pickup_lat' => 40.7128,
            'pickup_lng' => -74.0060,
            'dropoff_address' => '300 Broadway',
            'dropoff_lat' => 40.7282,
            'dropoff_lng' => -74.0020,
            'ride_type' => 'economy',
        ], $overrides);
    }

    private function makeDriver(bool $available = true, string $vehicle = 'Toyota Corolla'): Driver
    {
        return Driver::create([
            'user_id' => $this->createUser()->id,
            'full_name' => 'Kwame Mensah',
            'phone' => '0800000001',
            'license_number' => 'LIC-'.uniqid(),
            'vehicle_type' => $vehicle,
            'is_available' => $available,
        ]);
    }

    public function test_selected_vehicle_is_bound_to_the_requested_ride(): void
    {
        $rider = $this->actingAsUser();
        $driver = $this->makeDriver();

        $res = $this->postJson('/api/rides', $this->payload(['vehicle_id' => $driver->id]));

        $res->assertStatus(201)
            ->assertJsonPath('data.status', 'requested')
            ->assertJsonPath('data.driver_id', $driver->id)
            ->assertJsonPath('data.vehicle_type', 'Toyota Corolla');

        $ride = Ride::findOrFail($res->json('data.id'));
        $this->assertSame($driver->id, $ride->driver_id);
        $this->assertSame('Toyota Corolla', $ride->vehicle_type);

        // The rider sees who the request went to.
        $this->getJson("/api/rides/{$ride->id}")
            ->assertOk()
            ->assertJsonPath('data.driver.full_name', 'Kwame Mensah')
            ->assertJsonPath('data.vehicle_type', 'Toyota Corolla');
    }

    public function test_vehicle_that_is_no_longer_available_is_rejected(): void
    {
        $this->actingAsUser();
        $driver = $this->makeDriver(false);

        $this->postJson('/api/rides', $this->payload(['vehicle_id' => $driver->id]))
            ->assertStatus(422)
            ->assertJsonPath('message', 'The selected vehicle is no longer available. Please choose another vehicle.');

        $this->assertSame(0, Ride::count());
    }

    public function test_unknown_vehicle_is_rejected_without_creating_a_ride(): void
    {
        $this->actingAsUser();

        $this->postJson('/api/rides', $this->payload([
            'vehicle_id' => '00000000-0000-4000-8000-000000000000',
        ]))->assertStatus(422);

        $this->assertSame(0, Ride::count());
    }

    public function test_only_the_requested_driver_can_accept_a_booked_ride(): void
    {
        $rider = $this->actingAsUser();
        $driver = $this->makeDriver();
        $otherDriver = $this->makeDriver(true, 'Hyundai i10');

        $rideId = $this->postJson('/api/rides', $this->payload(['vehicle_id' => $driver->id]))
            ->assertStatus(201)
            ->json('data.id');

        $this->actingAs($otherDriver->user, 'sanctum')
            ->postJson("/api/rides/{$rideId}/accept")
            ->assertStatus(409)
            ->assertJsonPath('message', 'This ride was requested for another driver');

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/rides/{$rideId}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted')
            ->assertJsonPath('data.driver_id', $driver->id);
    }

    public function test_ride_without_a_selected_vehicle_stays_open_to_any_driver(): void
    {
        $this->actingAsUser();
        $driver = $this->makeDriver();

        $rideId = $this->postJson('/api/rides', $this->payload())
            ->assertStatus(201)
            ->assertJsonPath('data.driver_id', null)
            ->json('data.id');

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/rides/{$rideId}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted');
    }
}
