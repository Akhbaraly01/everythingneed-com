<?php

namespace Tests\Feature\Delivery;

use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Wave T — Delivery module had no dedicated suite: registration,
 * availability, ownership gates (self/admin/vendor_admin vs stranger),
 * completion counters, and rate math.
 */
class DeliveryLifecycleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        Cache::forget('rbac.matrix');
    }

    private function register(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/delivery/managers', array_merge([
            'full_name' => 'Wavet Rider',
            'phone' => '+233201234567',
            'vehicle_type' => 'motorbike',
        ], $overrides));
    }

    public function test_guest_cannot_touch_delivery(): void
    {
        $this->getJson('/api/delivery/managers')->assertStatus(401);
        $this->postJson('/api/delivery/managers', ['full_name' => 'x', 'phone' => 'x'])
            ->assertStatus(401);
    }

    public function test_manager_registration_defaults(): void
    {
        $this->actingAsUser();

        $res = $this->register()->assertStatus(201);
        $this->assertTrue($res->json('data.is_available'));
        $this->assertSame(0, $res->json('data.completed_deliveries'));
        $this->assertSame(0, (int) $res->json('data.rating'));
    }

    public function test_registration_validates(): void
    {
        $this->actingAsUser();

        $this->postJson('/api/delivery/managers', ['full_name' => 'No phone'])
            ->assertStatus(422);
    }

    public function test_availability_and_my_deliveries(): void
    {
        $this->actingAsUser();
        $this->register()->assertStatus(201);

        $this->putJson('/api/delivery/availability', ['is_available' => false])->assertOk();

        $mine = $this->getJson('/api/delivery/my')->assertOk()->json('data');
        $this->assertFalse($mine['is_available']);
        $this->assertSame(0, $mine['completed_deliveries']);
    }

    public function test_availability_requires_a_profile(): void
    {
        $this->actingAsUser();

        $this->putJson('/api/delivery/availability', ['is_available' => true])
            ->assertStatus(404);
        $this->getJson('/api/delivery/my')->assertStatus(404);
    }

    public function test_cross_user_writes_are_denied(): void
    {
        $owner = $this->createUser();
        $this->actingAs($owner, 'sanctum');
        $id = $this->register()->assertStatus(201)->json('data.id');

        $stranger = $this->createUser();
        $this->actingAs($stranger, 'sanctum');

        $this->putJson('/api/delivery/managers/' . $id, ['vehicle_type' => 'van'])
            ->assertStatus(403);
        $this->postJson('/api/delivery/managers/' . $id . '/deliver')->assertStatus(403);
        $this->getJson('/api/delivery/managers/' . $id)->assertStatus(403);
    }

    public function test_vendor_admin_sees_stripped_profile(): void
    {
        $owner = $this->createUser();
        $this->actingAs($owner, 'sanctum');
        $id = $this->register()->assertStatus(201)->json('data.id');

        $vendor = $this->createUser();
        $this->assignRole($vendor, 'vendor_admin');
        $this->actingAs($vendor, 'sanctum');

        $res = $this->getJson('/api/delivery/managers/' . $id)->assertOk();
        // Vendors see the public-safe profile — never the phone number.
        $this->assertArrayNotHasKey('phone', $res->json('data'));
        $this->assertSame('Wavet Rider', $res->json('data.full_name'));
    }

    public function test_self_and_admin_see_full_profile(): void
    {
        $owner = $this->createUser();
        $this->actingAs($owner, 'sanctum');
        $id = $this->register()->assertStatus(201)->json('data.id');

        $self = $this->getJson('/api/delivery/managers/' . $id)->assertOk()->json('data');
        $this->assertSame('+233201234567', $self['phone']);

        $admin = $this->createAdmin();
        $this->actingAs($admin, 'sanctum');
        $this->putJson('/api/delivery/managers/' . $id, ['vehicle_type' => 'van'])
            ->assertOk()
            ->assertJsonPath('data.vehicle_type', 'van');
    }

    public function test_completion_counters(): void
    {
        $this->actingAsUser();
        $id = $this->register()->assertStatus(201)->json('data.id');

        $this->postJson('/api/delivery/managers/' . $id . '/deliver')
            ->assertOk()
            ->assertJsonPath('data.outcome', 'delivered')
            ->assertJsonPath('data.completed_deliveries', 1);

        $this->postJson('/api/delivery/managers/' . $id . '/fail', ['reason' => 'Gate locked'])
            ->assertOk()
            ->assertJsonPath('data.outcome', 'failed')
            ->assertJsonPath('data.completed_deliveries', 1);
    }

    public function test_rates_math(): void
    {
        $this->actingAsUser();

        // Phase 10 introduced four tiers, a per-kg weight charge and package
        // size factors. The default tier is `standard` and the default size is
        // `medium` (1.3x), so an estimate is no longer flat base + distance.
        // Deriving expectations from config keeps this test honest when the
        // commercial rates are re-tuned.
        $standard = config('rides.delivery.tiers.standard');
        $sizeFactor = (float) config('rides.delivery.size_factors.medium');

        $res = $this->getJson('/api/delivery/rates?distance_km=10')->assertOk()->json('data');

        $this->assertSame('standard', $res['tier']);
        $this->assertSame((float) $standard['base'], (float) $res['base_rate']);
        $this->assertSame((float) $standard['per_km'], (float) $res['per_km_rate']);
        $this->assertSame($sizeFactor, (float) $res['size_factor']);

        $expected = round(max(
            (float) $standard['minimum'],
            ((float) $standard['base'] + 10 * (float) $standard['per_km']) * $sizeFactor
        ), 2);
        $this->assertSame($expected, round((float) $res['estimated_total'], 2));

        // A small (1.0x) parcel removes the multiplier, so base + distance is
        // directly checkable.
        $small = $this->getJson('/api/delivery/rates?distance_km=10&size=small')->assertOk()->json('data');
        $this->assertSame(
            round((float) $standard['base'] + 10 * (float) $standard['per_km'], 2),
            round((float) $small['estimated_total'], 2)
        );

        // Weight is charged at the tier per-kg rate, before the size factor.
        $weighted = $this->getJson('/api/delivery/rates?distance_km=10&size=small&weight_kg=5')->assertOk()->json('data');
        $this->assertSame(
            round((float) $standard['base'] + 10 * (float) $standard['per_km'] + 5 * (float) $standard['per_kg'], 2),
            round((float) $weighted['estimated_total'], 2)
        );

        // Tier ordering must hold for an identical request.
        $economy = $this->getJson('/api/delivery/rates?distance_km=10&size=small&tier=economy')->assertOk()->json('data');
        $sameDay = $this->getJson('/api/delivery/rates?distance_km=10&size=small&tier=same-day')->assertOk()->json('data');
        $this->assertLessThan((float) $small['estimated_total'], (float) $economy['estimated_total']);
        $this->assertGreaterThan((float) $small['estimated_total'], (float) $sameDay['estimated_total']);

        $bare = $this->getJson('/api/delivery/rates')->assertOk()->json('data');
        $this->assertNull($bare['estimated_total']);
    }
}
