<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Healthcare\Entities\Doctor;
use Modules\Needs\Entities\NeedProviderProfile;
use Tests\TestCase;

/**
 * SEC-003: object-level authorization re-run across the surfaces added in
 * the recent plans — home-section admin, doctor availability (HEALTH-006A)
 * and the provider directory/onboarding.
 *
 * Probes per surface:
 *  1. guest and unprivileged actors are refused (401/403),
 *  2. ownership is derived from the authenticated actor — never from
 *     client payload fields (user_id / id / status stuffing),
 *  3. public directory rows carry no reviewer-only or PII fields.
 */
class ObjectLevelAuthzProbeTest extends TestCase
{
    use RefreshDatabase;

    private function createOwnedDoctor(string $ownerUserId): Doctor
    {
        $doctor = Doctor::create([
            'full_name' => 'Dr. Object Probe',
            'specialization' => 'Cardiology',
            'qualification' => 'MBBS, MD',
            'experience_years' => 10,
            'consultation_fee' => 50.00,
            'virtual_fee' => 40.00,
            'is_available' => true,
            'user_id' => $ownerUserId,
        ]);

        $this->publishDoctorAvailability($doctor);

        return $doctor;
    }

    /** SEC-003 · Home admin builder: writes are closed to guests and plain users. */
    public function test_home_section_admin_writes_refuse_guests_and_unprivileged_users(): void
    {
        $id = (string) Str::uuid();

        $this->getJson('/api/admin/home-sections')->assertStatus(401);
        $this->postJson('/api/admin/home-sections', ['name' => 'X'])->assertStatus(401);
        $this->putJson('/api/admin/home-sections/reorder', ['order' => []])->assertStatus(401);
        $this->putJson("/api/admin/home-sections/{$id}", ['is_visible' => false])->assertStatus(401);
        $this->deleteJson("/api/admin/home-sections/{$id}")->assertStatus(401);

        $user = $this->createUser();
        $this->actingAs($user, 'sanctum')->getJson('/api/admin/home-sections')->assertStatus(403);
        $this->actingAs($user, 'sanctum')->postJson('/api/admin/home-sections', ['name' => 'X'])->assertStatus(403);
        $this->actingAs($user, 'sanctum')->putJson('/api/admin/home-sections/reorder', ['order' => []])->assertStatus(403);
        $this->actingAs($user, 'sanctum')->putJson("/api/admin/home-sections/{$id}", ['is_visible' => false])->assertStatus(403);
        $this->actingAs($user, 'sanctum')->deleteJson("/api/admin/home-sections/{$id}")->assertStatus(403);
    }

    /** SEC-003 · Doctor availability: object scope is owner-or-admin, not any authed user. */
    public function test_doctor_availability_is_object_scoped_to_owner_or_admin(): void
    {
        $owner = $this->createUser();
        $doctor = $this->createOwnedDoctor((string) $owner->id);

        $write = ['slots' => [['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '17:00']]];

        // Guests: 401 on the write and the raw schedule (calendar stays public).
        $this->putJson("/api/doctors/{$doctor->id}/availability", $write)->assertStatus(401);
        $this->getJson("/api/doctors/{$doctor->id}/schedule")->assertStatus(401);

        // Another authenticated user (no healthcare permission): object-level 403.
        $attacker = $this->createUser();
        $this->actingAs($attacker, 'sanctum')
            ->putJson("/api/doctors/{$doctor->id}/availability", $write)
            ->assertStatus(403);
        $this->actingAs($attacker, 'sanctum')
            ->getJson("/api/doctors/{$doctor->id}/schedule")
            ->assertStatus(403);

        // Another doctor (owns a different row): still object-scoped 403.
        $otherDoctorUser = $this->createUser();
        $this->createOwnedDoctor((string) $otherDoctorUser->id);
        $this->actingAs($otherDoctorUser, 'sanctum')
            ->putJson("/api/doctors/{$doctor->id}/availability", $write)
            ->assertStatus(403);

        // The owning doctor writes their own schedule (engine soft-deletes
        // the old week and leaves exactly the posted slots).
        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/doctors/{$doctor->id}/availability", $write)
            ->assertStatus(201);
        $ownerRules = \Illuminate\Support\Facades\DB::table('doctor_availability_rules')
            ->where('doctor_id', (string) $doctor->id)
            ->whereNull('deleted_at')
            ->count();
        $this->assertSame(1, $ownerRules, 'replaceSchedule must leave exactly the posted slots for THIS doctor');

        // Unknown id answers 404 even for the owner (no silent create).
        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/doctors/'.(string) Str::uuid().'/availability', $write)
            ->assertStatus(404);

        // The computed calendar stays guest-readable (patients book from it).
        $this->getJson("/api/doctors/{$doctor->id}/availability")->assertOk();
    }

    /** SEC-003 · Provider onboarding: payload stuffing cannot address another user's row. */
    public function test_provider_profile_writes_stay_owner_scoped(): void
    {
        $victim = $this->createUser();
        $victimProfile = NeedProviderProfile::create([
            'user_id' => $victim->id,
            'display_name' => 'Victim Provider',
            'status' => NeedProviderProfile::STATUS_APPROVED,
            'is_available' => true,
        ]);

        $attacker = $this->createUser();

        // Attacker stuffs user_id / id / status — all must be ignored.
        $this->actingAs($attacker, 'sanctum')
            ->postJson('/api/provider-profile', [
                'display_name' => 'Attacker Provider',
                'user_id' => (string) $victim->id,
                'id' => (string) $victimProfile->id,
                'status' => NeedProviderProfile::STATUS_APPROVED,
            ])
            ->assertStatus(201);

        $victimProfile->refresh();
        $this->assertSame('Victim Provider', $victimProfile->display_name, 'victim row must be untouched');
        $this->assertSame($victim->id, $victimProfile->user_id);

        $attackerProfile = NeedProviderProfile::where('user_id', $attacker->id)->firstOrFail();
        $this->assertSame('Attacker Provider', $attackerProfile->display_name);
        $this->assertSame(
            NeedProviderProfile::STATUS_DRAFT,
            $attackerProfile->status,
            'client-supplied status is discarded — only the submit flag drives it',
        );

        // Availability flip reaches only the caller's own row.
        $this->actingAs($attacker, 'sanctum')
            ->postJson('/api/provider-profile/availability', [
                'is_available' => false,
                'user_id' => (string) $victim->id,
            ])
            ->assertOk();
        $this->assertTrue((bool) NeedProviderProfile::where('user_id', $victim->id)->firstOrFail()->is_available);
        $this->assertFalse((bool) $attackerProfile->fresh()->is_available);

        // show() answers with the caller's profile only.
        $this->actingAs($attacker, 'sanctum')
            ->getJson('/api/provider-profile')
            ->assertOk()
            ->assertJsonPath('data.user_id', (string) $attacker->id);
    }

    /**
     * Guest probes live in their own method: actingAs() persists for every
     * later request in a test, so a "guest" assertion after actingAs would
     * silently run as that user.
     */
    public function test_provider_surfaces_reject_guests(): void
    {
        $this->getJson('/api/need-providers')->assertStatus(401);
        $this->getJson('/api/provider-profile')->assertStatus(401);
        $this->postJson('/api/provider-profile', ['display_name' => 'Ghost Provider'])->assertStatus(401);
        $this->postJson('/api/provider-profile/availability', ['is_available' => false])->assertStatus(401);
    }

    /** SEC-003 · Directories expose public-safe rows: no reviewer fields, no contact PII. */
    public function test_directory_rows_carry_no_reviewer_or_pii_fields(): void
    {
        $provider = $this->createUser();
        NeedProviderProfile::create([
            'user_id' => $provider->id,
            'display_name' => 'Visible Provider',
            'status' => NeedProviderProfile::STATUS_APPROVED,
            'is_available' => true,
            'qualifications' => ['MSc Plumbing'],
            'evidence_urls' => ['https://evidence.example.com/secret.pdf'],
        ]);

        $viewer = $this->createUser();
        $row = $this->actingAs($viewer, 'sanctum')
            ->getJson('/api/need-providers')
            ->assertOk()
            ->json('data.0');

        $this->assertSame('Visible Provider', $row['display_name'] ?? null);
        foreach (['evidence_urls', 'qualifications', 'kyc_state', 'review_note', 'email', 'phone'] as $field) {
            $this->assertArrayNotHasKey($field, $row, "Provider directory must not expose {$field}");
        }

        // Healthcare directory is public and equally minimal.
        $this->createOwnedDoctor((string) $this->createUser()->id);
        $doctorRow = $this->getJson('/api/doctors')->assertOk()->json('data.0');
        foreach (['email', 'phone', 'user_id', 'password'] as $field) {
            $this->assertArrayNotHasKey($field, $doctorRow, "Doctor directory must not expose {$field}");
        }
    }
}
