<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Feature suites issue many requests from the same test IP. Clear the
        // anonymous/named throttle counters so authorization assertions are
        // not masked by HTTP 429 from a previous test in the same process.
        \Illuminate\Support\Facades\Cache::flush();
    }

    /**
     * The effective-permission resolver memoises the role matrix for 300
     * seconds. A test that seeds the matrix must not leak it into the next
     * test: the rows themselves roll back with the transaction, but the
     * memoised copy would survive. Flushing it per test keeps the "deny by
     * default" baseline the permission-enforcement tests assert, while a
     * test that seeds the matrix still sees it.
     */
    protected function tearDown(): void
    {
        Cache::forget('rbac.matrix');

        parent::tearDown();
    }

    protected function createUser(array $attributes = []): \App\Models\User
    {
        return \App\Models\User::factory()->create($attributes);
    }

    protected function createAdmin(): \App\Models\User
    {
        $user = $this->createUser();
        $this->assignRole($user, 'super_admin');
        return $user;
    }

    /**
     * Publish a broad recurring schedule for a test doctor so booking tests
     * exercise the real availability engine instead of mocking it.
     */
    protected function publishDoctorAvailability(
        \Modules\Healthcare\Entities\Doctor $doctor,
        array $attributes = [],
        array $days = [0, 1, 2, 3, 4, 5, 6]
    ): void {
        foreach ($days as $day) {
            \Modules\Healthcare\Entities\DoctorAvailabilityRule::create(array_merge([
                'doctor_id' => $doctor->id,
                'day_of_week' => $day,
                'start_time' => '08:00:00',
                'end_time' => '18:00:00',
                'slot_duration_minutes' => 30,
                'buffer_minutes' => 0,
                'capacity' => 1,
                'consultation_type' => 'all',
                'timezone' => 'UTC',
                'is_active' => true,
            ], $attributes, [
                'doctor_id' => $doctor->id,
                'day_of_week' => $day,
            ]));
        }
    }

    protected function createVendorUser(): \App\Models\User
    {
        $user = $this->createUser();
        $this->assignRole($user, 'user');
        return $user;
    }

    protected function assignRole(\App\Models\User $user, string $role): void
    {
        \App\Models\UserRole::create([
            'user_id' => $user->id,
            'role' => $role,
        ]);
    }

    protected function createVendor(\App\Models\User $user, array $attributes = []): \Modules\Vendors\Entities\Vendor
    {
        return \Modules\Vendors\Entities\Vendor::create(array_merge([
            'user_id' => $user->id,
            'store_name' => fake()->company(),
            'category' => 'general',
            'is_verified' => true,
        ], $attributes));
    }

    protected function actingAsAdmin(): \App\Models\User
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin, 'sanctum');
        return $admin;
    }

    protected function actingAsUser(?string $role = null): \App\Models\User
    {
        $user = $this->createUser();
        if ($role) {
            $this->assignRole($user, $role);
        }
        $this->actingAs($user, 'sanctum');
        return $user;
    }

    /**
     * Publish a need request through the real moderator endpoint. Tests that
     * exercise offers, bookings, chat or matching must follow the privacy
     * contract: a submitted request stays private until admin approval.
     */
    protected function publishNeedRequest(string $id): void
    {
        $previous = $this->app['auth']->guard('sanctum')->user();
        $moderator = $this->createUser();
        $this->assignRole($moderator, 'needs_admin');
        $this->actingAs($moderator, 'sanctum');

        $this->postJson("/api/need-requests/{$id}/publish")->assertOk();

        if ($previous) {
            $this->actingAs($previous, 'sanctum');
        }
    }
}
