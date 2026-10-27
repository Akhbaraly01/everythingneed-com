<?php

namespace Tests\Feature\Rides;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Rides\Entities\Driver;
use Modules\Rides\Entities\Ride;
use Tests\TestCase;

/**
 * RIDE-002: the driver open-request feed lets an online driver browse
 * unassigned, immediately-actionable ride requests (status = requested,
 * no driver bound, not scheduled) and accept one.
 */
class DriverOpenRequestsTest extends TestCase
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

    public function test_open_feed_lists_unassigned_requested_rides(): void
    {
        $this->actingAsUser();
        $driver = $this->makeDriver();

        $openRideId = $this->postJson('/api/rides', $this->payload())
            ->assertStatus(201)
            ->assertJsonPath('data.driver_id', null)
            ->json('data.id');

        $boundRideId = $this->postJson('/api/rides', $this->payload(['vehicle_id' => $driver->id]))
            ->assertStatus(201)
            ->json('data.id');

        $this->actingAs($driver->user, 'sanctum')
            ->getJson('/api/drivers/rides/open')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $openRideId);
    }

    public function test_open_feed_excludes_rides_bound_to_a_driver(): void
    {
        $this->actingAsUser();
        $driver = $this->makeDriver();

        $this->postJson('/api/rides', $this->payload(['vehicle_id' => $driver->id]))
            ->assertStatus(201);

        $this->actingAs($driver->user, 'sanctum')
            ->getJson('/api/drivers/rides/open')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_open_feed_excludes_non_requested_statuses(): void
    {
        $this->actingAsUser();
        $driver = $this->makeDriver();

        // Create a requested ride then accept it.
        $rideId = $this->postJson('/api/rides', $this->payload())
            ->assertStatus(201)
            ->json('data.id');

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/rides/{$rideId}/accept")
            ->assertOk();

        // A completed ride directly.
        Ride::create(array_merge($this->payload(), [
            'user_id' => $this->createUser()->id,
            'status' => 'completed',
            'driver_id' => null,
        ]));

        // A cancelled ride directly.
        Ride::create(array_merge($this->payload(), [
            'user_id' => $this->createUser()->id,
            'status' => 'cancelled',
            'driver_id' => null,
        ]));

        $this->actingAs($driver->user, 'sanctum')
            ->getJson('/api/drivers/rides/open')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_open_feed_excludes_scheduled_rides(): void
    {
        $driver = $this->makeDriver();

        Ride::create(array_merge($this->payload(), [
            'user_id' => $this->createUser()->id,
            'status' => 'requested',
            'driver_id' => null,
            'scheduled_for' => now()->addHours(2),
        ]));

        $this->actingAs($driver->user, 'sanctum')
            ->getJson('/api/drivers/rides/open')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_non_driver_cannot_access_open_feed(): void
    {
        $this->actingAsUser();

        $this->getJson('/api/drivers/rides/open')
            ->assertStatus(403)
            ->assertJsonPath('message', 'Driver profile required');
    }

    public function test_unavailable_driver_cannot_access_open_feed(): void
    {
        $driver = $this->makeDriver(false);

        $this->actingAs($driver->user, 'sanctum')
            ->getJson('/api/drivers/rides/open')
            ->assertStatus(403)
            ->assertJsonPath('message', 'Go online to see open ride requests.');
    }

    public function test_accepting_a_ride_removes_it_from_the_open_feed(): void
    {
        $this->actingAsUser();
        $driver = $this->makeDriver();
        $otherDriver = $this->makeDriver(true, 'Hyundai i10');

        $rideId = $this->postJson('/api/rides', $this->payload())
            ->assertStatus(201)
            ->json('data.id');

        // Both drivers see it in the open feed first.
        $this->actingAs($driver->user, 'sanctum')
            ->getJson('/api/drivers/rides/open')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // One driver accepts it.
        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/rides/{$rideId}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted');

        // The other driver no longer sees it.
        $this->actingAs($otherDriver->user, 'sanctum')
            ->getJson('/api/drivers/rides/open')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_open_feed_is_paginated(): void
    {
        $this->actingAsUser();
        $driver = $this->makeDriver();

        // Create 3 open rides.
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/rides', $this->payload())->assertStatus(201);
        }

        $this->actingAs($driver->user, 'sanctum')
            ->getJson('/api/drivers/rides/open?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2);
    }
}
