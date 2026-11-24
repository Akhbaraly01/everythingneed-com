<?php

namespace Tests\Feature\Transportation;

use Illuminate\Support\Str;
use Modules\Rides\Entities\Driver;
use Modules\Rides\Entities\Ride;
use Modules\Rides\Entities\Vehicle;
use Tests\TestCase;

/**
 * The fleet moderation console.
 *
 * A provider only becomes a working provider when an administrator approves
 * them, and the counters the console shows are live counts of the real rows.
 */
class TransportModerationTest extends TestCase
{
    private function makeDriver(array $attributes = []): Driver
    {
        $user = $this->createUser();

        return Driver::create(array_merge([
            'user_id' => $user->id,
            'full_name' => 'Abena Quartey',
            'phone' => '+233 24 555 0202',
            'license_number' => 'LIC-'.uniqid(),
            'vehicle_type' => 'Van',
            'is_available' => true,
            'verification_status' => Driver::VERIFICATION_PENDING,
        ], $attributes));
    }

    public function test_the_admin_can_list_the_drivers_and_their_fleet(): void
    {
        $driver = $this->makeDriver();
        Vehicle::create([
            'id' => (string) Str::uuid(),
            'driver_id' => $driver->id,
            'make' => 'Nissan',
            'model' => 'NV350',
            'year' => 2020,
            'color' => 'White',
            'license_plate' => 'GH-TEST-'.uniqid(),
            'vehicle_type' => 'Van',
            'is_active' => true,
        ]);

        $this->actingAsAdmin();

        $this->getJson('/api/admin/transport/drivers')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.full_name', 'Abena Quartey')
            ->assertJsonPath('data.0.verification_status', Driver::VERIFICATION_PENDING)
            ->assertJsonCount(1, 'data.0.vehicles');
    }

    public function test_the_admin_can_filter_the_driver_list_by_verification_state(): void
    {
        $this->makeDriver();
        $this->makeDriver(['verification_status' => Driver::VERIFICATION_APPROVED]);

        $this->actingAsAdmin();

        $this->getJson('/api/admin/transport/drivers?status=approved')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.verification_status', Driver::VERIFICATION_APPROVED);
    }

    public function test_the_admin_can_search_the_driver_list(): void
    {
        $this->makeDriver(['full_name' => 'Esi Owusu']);
        $this->makeDriver(['full_name' => 'Yaw Boakye']);

        $this->actingAsAdmin();

        $this->getJson('/api/admin/transport/drivers?search=Esi')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.full_name', 'Esi Owusu');
    }

    public function test_approving_a_driver_lets_them_quote(): void
    {
        $driver = $this->makeDriver();
        $this->actingAsUser();

        $bookingId = $this->postJson('/api/transport/bookings', [
            'service_type' => 'moving-services',
            'pickup_address' => '1 High Street',
            'dropoff_address' => '2 Low Street',
        ])->assertStatus(201)->json('data.id');

        // An unverified provider cannot take the work.
        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 60])
            ->assertStatus(403)
            ->assertJsonPath('message', 'Your provider account is awaiting verification');

        $this->actingAsAdmin();

        $this->putJson("/api/admin/transport/drivers/{$driver->id}/verification", [
            'verification_status' => Driver::VERIFICATION_APPROVED,
        ])
            ->assertOk()
            ->assertJsonPath('data.verification_status', Driver::VERIFICATION_APPROVED);

        $this->assertNotNull($driver->fresh()->verified_at);

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 60])
            ->assertOk()
            ->assertJsonPath('data.quoted_price', 60);
    }

    public function test_an_unverified_provider_does_not_see_the_open_feed(): void
    {
        $driver = $this->makeDriver();

        $this->actingAs($driver->user, 'sanctum')
            ->getJson('/api/drivers/transport/open')
            ->assertStatus(403)
            ->assertJsonPath('message', 'Your provider account is awaiting verification.');
    }

    public function test_the_admin_can_take_a_vehicle_out_of_service(): void
    {
        $driver = $this->makeDriver(['verification_status' => Driver::VERIFICATION_APPROVED]);
        $vehicle = Vehicle::create([
            'id' => (string) Str::uuid(),
            'driver_id' => $driver->id,
            'make' => 'Toyota',
            'model' => 'Hiace',
            'year' => 2019,
            'color' => 'Silver',
            'license_plate' => 'GH-TEST-'.uniqid(),
            'vehicle_type' => 'Van',
            'is_active' => true,
        ]);

        $this->actingAsAdmin();

        $this->putJson("/api/admin/transport/vehicles/{$vehicle->id}", [
            'verification_status' => Driver::VERIFICATION_REJECTED,
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.verification_status', Driver::VERIFICATION_REJECTED)
            ->assertJsonPath('data.is_active', false);

        $this->assertFalse($vehicle->fresh()->is_active);
    }

    public function test_the_stats_are_live_counts_of_the_real_rows(): void
    {
        $driver = $this->makeDriver(['verification_status' => Driver::VERIFICATION_APPROVED]);
        $this->actingAsUser();

        $this->postJson('/api/transport/bookings', [
            'service_type' => 'flight-services',
            'pickup_address' => 'Warehouse',
            'dropoff_address' => 'Store',
        ])->assertStatus(201);

        $this->actingAsAdmin();
        $stats = $this->getJson('/api/admin/transport/stats')
            ->assertOk()
            ->json('data');

        $this->assertSame(1, $stats['bookings_total']);
        $this->assertSame(1, $stats['drivers_total']);
        $this->assertSame(1, $stats['drivers_by_verification'][Driver::VERIFICATION_APPROVED]);
        $this->assertSame(1, $stats['bookings_by_vertical']['flight-services']);
        $this->assertSame(0, $stats['quotes_open']);
    }

    public function test_the_console_is_closed_to_ordinary_users(): void
    {
        $this->actingAsUser();
        $this->getJson('/api/admin/transport/drivers')->assertStatus(403);

        $this->getJson('/api/admin/transport/stats')->assertStatus(403);
    }

    public function test_the_admin_queue_shows_the_quoted_state(): void
    {
        $driver = $this->makeDriver(['verification_status' => Driver::VERIFICATION_APPROVED]);
        $this->actingAsUser();

        $bookingId = $this->postJson('/api/transport/bookings', [
            'service_type' => 'moving-services',
            'pickup_address' => '1 High Street',
            'dropoff_address' => '2 Low Street',
        ])->assertStatus(201)->json('data.id');

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 70])
            ->assertOk();

        $this->actingAsAdmin();

        $this->getJson('/api/admin/transport/rides?status=quoted')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', Ride::STATUS_QUOTED);
    }
}
