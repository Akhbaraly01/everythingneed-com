<?php

namespace Tests\Feature\BuildingServices;

use App\Models\User;
use Database\Seeders\BuildingServicesTaxonomyBridgeSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\BuildingServices\Entities\BuildingBookingEvent;
use Modules\BuildingServices\Entities\BuildingServiceBooking;
use Modules\BuildingServices\Entities\ServiceWorker;
use Modules\Needs\Entities\NeedCategory;
use Modules\Reviews\Entities\Review;
use Modules\Services\Entities\ServiceCategory;
use Tests\TestCase;

/**
 * P0 building-services hardening:
 * - public PII redaction (API + Inertia);
 * - persisted budget/notes/currency;
 * - idempotent booking and database-enforced slot uniqueness;
 * - actor-specific read/transition/assignment permissions;
 * - server-owned audit events and soft-delete-safe owner lists.
 */
class BuildingServicesHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function makeWorker(?User $user = null, string $type = 'plumber', bool $available = true): ServiceWorker
    {
        return ServiceWorker::create([
            'user_id' => ($user ?? $this->createUser())->id,
            'full_name' => 'Hardening Worker',
            'phone' => '08000000'.random_int(10, 99),
            'worker_type' => $type,
            'is_available' => $available,
        ]);
    }

    private function book(User $user, array $overrides = []): TestResponse
    {
        return $this->actingAs($user, 'sanctum')
            ->postJson('/api/building-services/book', array_merge([
                'worker_type' => 'plumber',
                'scheduled_date' => '2032-01-10',
                'scheduled_time' => '10:00',
                'address' => '14 Hardening Way',
                'description' => 'Fix the leaking pipe',
            ], $overrides));
    }

    public function test_public_worker_payloads_and_inertia_props_never_expose_phone_or_user_id(): void
    {
        $worker = $this->makeWorker();

        $listing = $this->getJson('/api/building-services')->assertOk()->json('data.0');
        $this->assertArrayNotHasKey('phone', $listing);
        $this->assertArrayNotHasKey('user_id', $listing);

        $profile = $this->getJson("/api/building-services/workers/{$worker->id}")->assertOk()->json('data');
        $this->assertArrayNotHasKey('phone', $profile);
        $this->assertArrayNotHasKey('user_id', $profile);

        $directory = $this->getJson('/api/building-services/workers')->assertOk()->json('data.0');
        $this->assertArrayNotHasKey('phone', $directory);
        $this->assertArrayNotHasKey('user_id', $directory);

        $owner = $this->createUser();
        $this->book($owner, ['worker_id' => $worker->id])->assertCreated();

        $this->actingAs($owner)
            ->get('/building-services')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('building-services/Index')
                ->has('services', 1)
                ->missing('services.0.phone')
                ->missing('services.0.user_id')
                ->has('myBookings', 1)
                ->missing('myBookings.0.worker.phone')
                ->missing('myBookings.0.worker.user_id'));
    }

    public function test_booking_persists_budget_notes_currency_and_records_audit_events(): void
    {
        $owner = $this->createUser();
        $admin = $this->createAdmin();
        $worker = $this->makeWorker();

        $response = $this->book($owner, [
            'worker_id' => $worker->id,
            'estimated_cost' => 250.50,
            'notes' => 'Bring a replacement valve',
            'currency' => 'GHS',
        ])->assertCreated();

        $booking = BuildingServiceBooking::findOrFail($response->json('data.id'));
        $this->assertSame('250.50', $booking->estimated_cost);
        $this->assertSame('Bring a replacement valve', $booking->notes);
        $this->assertSame('GHS', $booking->currency);
        $this->assertSame($worker->id, $booking->worker_id);

        $this->assertSame(
            ['created', 'assigned'],
            BuildingBookingEvent::where('building_service_booking_id', $booking->id)
                ->orderBy('created_at')
                ->pluck('action')
                ->all()
        );

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/building-services/bookings/{$booking->id}/assign", [
                'worker_id' => $worker->id,
                'quoted_price' => 300,
            ])
            ->assertForbidden();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/building-services/bookings/{$booking->id}/assign", [
                'worker_id' => $worker->id,
                'quoted_price' => 300,
            ])
            ->assertOk()
            ->assertJsonPath('data.quoted_price', '300.00')
            ->assertJsonPath('data.currency', 'GHS');

        $detail = $this->actingAs($owner, 'sanctum')
            ->getJson("/api/building-services/bookings/{$booking->id}")
            ->assertOk()
            ->assertJsonPath('data.estimated_cost', '250.50')
            ->assertJsonPath('data.notes', 'Bring a replacement valve')
            ->assertJsonPath('data.quoted_price', '300.00')
            ->json('data');

        $this->assertCount(3, $detail['events']);
        $this->assertSame('quote_updated', $detail['events'][2]['action']);
    }

    public function test_idempotency_key_replays_the_same_booking_once(): void
    {
        $owner = $this->createUser();
        $this->makeWorker();

        $headers = ['Idempotency-Key' => 'booking-request-123'];
        $first = $this->actingAs($owner, 'sanctum')
            ->withHeaders($headers)
            ->postJson('/api/building-services/book', [
                'worker_type' => 'plumber',
                'scheduled_date' => '2032-02-01',
                'scheduled_time' => '09:00',
                'address' => '1 Idempotent St',
            ])
            ->assertCreated();

        $second = $this->actingAs($owner, 'sanctum')
            ->withHeaders($headers)
            ->postJson('/api/building-services/book', [
                'worker_type' => 'plumber',
                'scheduled_date' => '2032-02-01',
                'scheduled_time' => '09:00',
                'address' => '1 Idempotent St',
            ])
            ->assertOk();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, BuildingServiceBooking::count());
    }

    public function test_database_rejects_a_second_active_slot_even_when_the_controller_is_bypassed(): void
    {
        $owner = $this->createUser();
        $worker = $this->makeWorker();

        $this->book($owner, ['worker_id' => $worker->id])->assertCreated();

        $this->expectException(QueryException::class);

        BuildingServiceBooking::create([
            'user_id' => $owner->id,
            'worker_id' => $worker->id,
            'worker_type' => 'plumber',
            'service_category' => 'plumbing',
            'description' => 'Duplicate slot',
            'address' => '2 Duplicate St',
            'scheduled_date' => '2032-01-10',
            'scheduled_time' => '10:00',
            'status' => 'pending',
        ]);
    }

    public function test_assigned_worker_can_read_and_advance_but_cannot_cancel_or_reassign(): void
    {
        $owner = $this->createUser();
        $workerUser = $this->createUser();
        $worker = $this->makeWorker($workerUser);
        $otherWorker = $this->makeWorker(null, 'electrician');
        $stranger = $this->createUser();

        $bookingId = $this->book($owner, ['worker_id' => $worker->id])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($workerUser, 'sanctum')
            ->getJson("/api/building-services/bookings/{$bookingId}")
            ->assertOk()
            ->assertJsonPath('data.worker_id', $worker->id);

        $this->actingAs($workerUser, 'sanctum')
            ->getJson('/api/building-services/worker/jobs')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $bookingId);

        $this->actingAs($workerUser)
            ->get('/building-services/worker/jobs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('building-services/WorkerJobs'));

        $this->actingAs($workerUser, 'sanctum')
            ->postJson("/api/building-services/bookings/{$bookingId}/assign", ['worker_id' => $otherWorker->id])
            ->assertForbidden();

        $this->actingAs($stranger, 'sanctum')
            ->getJson("/api/building-services/bookings/{$bookingId}")
            ->assertNotFound();

        $this->actingAs($workerUser, 'sanctum')
            ->postJson("/api/building-services/bookings/{$bookingId}/transition", ['status' => 'confirmed'])
            ->assertOk();

        $this->actingAs($workerUser, 'sanctum')
            ->postJson("/api/building-services/bookings/{$bookingId}/transition", ['status' => 'in_progress'])
            ->assertOk();

        // A worker cannot cancel an active job or skip its lifecycle.
        $this->actingAs($workerUser, 'sanctum')
            ->postJson("/api/building-services/bookings/{$bookingId}/transition", ['status' => 'cancelled'])
            ->assertForbidden();

        $admin = $this->createUser();
        $this->assignRole($admin, 'building_admin');

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/building-services/bookings/{$bookingId}")
            ->assertOk()
            ->assertJsonPath('data.id', $bookingId);
    }

    public function test_owner_cannot_skip_lifecycle_states(): void
    {
        $owner = $this->createUser();
        $this->makeWorker();
        $bookingId = $this->book($owner)->assertCreated()->json('data.id');

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/building-services/bookings/{$bookingId}/transition", ['status' => 'completed'])
            ->assertForbidden();
    }

    public function test_owner_lists_exclude_soft_deleted_bookings(): void
    {
        $owner = $this->createUser();
        $this->makeWorker();

        $keepId = $this->book($owner, ['scheduled_date' => '2032-03-01'])->assertCreated()->json('data.id');
        $goneId = $this->book($owner, ['scheduled_date' => '2032-03-02'])->assertCreated()->json('data.id');

        BuildingServiceBooking::findOrFail($goneId)->delete();

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/building-services/my-bookings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $keepId);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/building-services/bookings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $keepId);
    }

    public function test_worker_type_and_time_are_validated(): void
    {
        $owner = $this->createUser();

        $this->book($owner, ['worker_type' => 'astronaut'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('worker_type');

        $this->book($owner, ['scheduled_time' => 'morning'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('scheduled_time');

        $this->book($owner, ['scheduled_date' => '2020-01-01'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('scheduled_date');
    }

    public function test_provider_registration_stays_private_until_an_admin_approves_it(): void
    {
        $provider = $this->createUser();
        $admin = $this->createAdmin();

        $registration = $this->actingAs($provider, 'sanctum')
            ->postJson('/api/building-services/workers/register', [
                'full_name' => 'Pending Provider',
                'phone' => '08012345678',
                'worker_type' => 'plumber',
                'bio' => 'Registered for the hardening test',
                'hourly_rate' => 45,
                'experience_years' => 6,
            ])
            ->assertCreated()
            ->assertJsonPath('data.is_verified', false)
            ->assertJsonPath('data.is_available', false);

        $workerId = $registration->json('data.id');

        $this->actingAs($provider)
            ->get('/building-services/worker/register')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('building-services/WorkerRegister'));

        $this->assertDatabaseHas('service_workers', [
            'id' => $workerId,
            'verification_status' => ServiceWorker::VERIFICATION_PENDING,
        ]);

        $this->actingAs($provider, 'sanctum')
            ->postJson('/api/building-services/workers/register', [
                'full_name' => 'Duplicate Provider',
                'phone' => '08012345679',
                'worker_type' => 'plumber',
            ])
            ->assertUnprocessable();

        $this->getJson('/api/building-services')
            ->assertOk()
            ->assertJsonMissing(['id' => $workerId]);

        $this->getJson("/api/building-services/workers/{$workerId}")
            ->assertNotFound();

        $owner = $this->createUser();
        $this->book($owner, ['worker_id' => $workerId])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Selected worker is not available');

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/building-services/admin/workers')
            ->assertForbidden();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/building-services/admin/workers?status=pending')
            ->assertOk()
            ->assertJsonPath('data.0.id', $workerId)
            ->assertJsonPath('data.0.phone', '08012345678');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/building-services/admin/workers/{$workerId}/verification", [
                'status' => ServiceWorker::VERIFICATION_APPROVED,
                'note' => 'Documents verified',
            ])
            ->assertOk()
            ->assertJsonPath('data.verification_status', ServiceWorker::VERIFICATION_APPROVED)
            ->assertJsonPath('data.is_available', true);

        $this->getJson('/api/building-services')
            ->assertOk()
            ->assertJsonPath('data.0.id', $workerId);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/building-services/admin/workers/{$workerId}/verification", [
                'status' => ServiceWorker::VERIFICATION_SUSPENDED,
            ])
            ->assertOk()
            ->assertJsonPath('data.verification_status', ServiceWorker::VERIFICATION_SUSPENDED);

        $this->getJson('/api/building-services')
            ->assertOk()
            ->assertJsonMissing(['id' => $workerId]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/building-services/admin/workers/{$workerId}/verification", [
                'status' => ServiceWorker::VERIFICATION_APPROVED,
            ])
            ->assertOk();

        $this->actingAs($provider, 'sanctum')
            ->getJson('/api/building-services/worker/profile')
            ->assertOk()
            ->assertJsonPath('data.id', $workerId)
            ->assertJsonPath('data.is_available', true);

        $this->actingAs($provider, 'sanctum')
            ->patchJson('/api/building-services/worker/availability', ['is_available' => false])
            ->assertOk()
            ->assertJsonPath('data.is_available', false);

        $this->getJson('/api/building-services')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($provider, 'sanctum')
            ->patchJson('/api/building-services/worker/availability', ['is_available' => true])
            ->assertOk();

        $this->book($owner, ['worker_id' => $workerId])
            ->assertCreated()
            ->assertJsonPath('data.worker_id', $workerId);
    }

    public function test_provider_verification_document_is_private_and_admin_reviewable(): void
    {
        Storage::fake('local');
        $provider = $this->createUser();
        $worker = $this->makeWorker($provider);
        $stranger = $this->createUser();

        $this->actingAs($provider, 'sanctum')
            ->post('/api/building-services/worker/document', [
                'document' => UploadedFile::fake()->image('trade-licence.jpg'),
            ])
            ->assertCreated()
            ->assertJsonPath('data.has_verification_document', true);

        $path = $worker->fresh()->verification_document_path;
        $this->assertStringStartsWith('building-workers/'.$worker->id.'/', $path);
        Storage::disk('local')->assertExists($path);

        $public = $this->getJson("/api/building-services/workers/{$worker->id}")->assertOk()->json('data');
        $this->assertArrayNotHasKey('verification_document_path', $public);
        $this->assertArrayNotHasKey('verification_document_name', $public);

        $this->actingAs($stranger, 'sanctum')
            ->getJson('/api/building-services/admin/workers')
            ->assertForbidden();

        $admin = $this->createAdmin();
        $rows = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/building-services/admin/workers?status=approved')
            ->assertOk()
            ->json('data');
        $row = collect($rows)->firstWhere('id', $worker->id);

        $this->assertNotNull($row);
        $this->assertSame('trade-licence.jpg', $row['verification_document_name']);
        $this->assertNotNull($row['verification_document_url']);
        $this->get($row['verification_document_url'])->assertOk();
    }

    public function test_worker_weekly_schedule_limits_auto_assignment(): void
    {
        $owner = $this->createUser();
        $worker = $this->makeWorker();
        $provider = $worker->user;
        $monday = now()->next('Monday')->toDateString();
        $tuesday = now()->next('Tuesday')->toDateString();

        $this->actingAs($provider, 'sanctum')
            ->patchJson('/api/building-services/worker/availability', [
                'is_available' => true,
                'availability_days' => [1],
                'availability_start' => '09:00',
                'availability_end' => '17:00',
            ])
            ->assertOk()
            ->assertJsonPath('data.availability_days.0', 1)
            ->assertJsonPath('data.availability_start', '09:00')
            ->assertJsonPath('data.availability_end', '17:00');

        $this->book($owner, ['scheduled_date' => $monday, 'scheduled_time' => '10:00'])
            ->assertCreated()
            ->assertJsonPath('data.worker_id', $worker->id);

        $this->book($owner, ['scheduled_date' => $monday, 'scheduled_time' => '18:00'])
            ->assertCreated()
            ->assertJsonPath('data.worker_id', null);

        $this->book($owner, ['scheduled_date' => $tuesday, 'scheduled_time' => '10:00'])
            ->assertCreated()
            ->assertJsonPath('data.worker_id', null);

        $this->book($owner, [
            'worker_id' => $worker->id,
            'scheduled_date' => $monday,
            'scheduled_time' => '18:00',
        ])->assertStatus(422);
    }

    public function test_worker_reviews_require_a_completed_booking_and_are_unique_per_booking(): void
    {
        $owner = $this->createUser();
        $worker = $this->makeWorker();
        $otherWorker = $this->makeWorker(null, 'electrician');
        $stranger = $this->createUser();

        $pendingId = $this->book($owner, ['worker_id' => $worker->id, 'scheduled_date' => '2032-04-01'])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/reviews', [
                'reviewable_type' => 'worker',
                'reviewable_id' => $worker->id,
                'booking_id' => $pendingId,
                'rating' => 5,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'You can review once the booking is completed');

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/reviews', [
                'reviewable_type' => 'worker',
                'reviewable_id' => $worker->id,
                'rating' => 5,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'A completed booking is required to review this worker');

        $completedId = $this->book($owner, ['worker_id' => $worker->id, 'scheduled_date' => '2032-04-02'])
            ->assertCreated()
            ->json('data.id');

        foreach (['confirmed', 'in_progress', 'completed'] as $status) {
            $this->actingAs($owner, 'sanctum')
                ->postJson("/api/building-services/bookings/{$completedId}/transition", [
                    'status' => $status,
                    'completion_note' => 'Fixed the leak and verified the pipework.',
                ])
                ->assertOk();
        }

        $this->actingAs($stranger, 'sanctum')
            ->postJson('/api/reviews', [
                'reviewable_type' => 'worker',
                'reviewable_id' => $worker->id,
                'booking_id' => $completedId,
                'rating' => 5,
            ])
            ->assertForbidden();

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/reviews', [
                'reviewable_type' => 'worker',
                'reviewable_id' => $otherWorker->id,
                'booking_id' => $completedId,
                'rating' => 5,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'The booking does not belong to this worker');

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/reviews', [
                'reviewable_type' => 'worker',
                'reviewable_id' => $worker->id,
                'booking_id' => $completedId,
                'rating' => 4,
                'comment' => 'Arrived on time and fixed the leak.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.is_verified_purchase', true)
            ->assertJsonPath('data.building_service_booking_id', $completedId);

        $this->assertDatabaseHas('reviews', [
            'user_id' => $owner->id,
            'reviewable_type' => 'worker',
            'reviewable_id' => $worker->id,
            'building_service_booking_id' => $completedId,
            'is_verified_purchase' => true,
        ]);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/reviews', [
                'reviewable_type' => 'worker',
                'reviewable_id' => $worker->id,
                'booking_id' => $completedId,
                'rating' => 1,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'You already reviewed this booking');

        $this->assertSame(1, Review::where('building_service_booking_id', $completedId)->count());

        $worker->refresh();
        $this->assertSame(1, $worker->completed_jobs);
        $this->assertSame(4.0, (float) $worker->rating);

        $reviewId = Review::where('building_service_booking_id', $completedId)->value('id');
        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/reviews/{$reviewId}", ['rating' => 3])
            ->assertOk();
        $this->assertSame(3.0, (float) $worker->fresh()->rating);

        $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/reviews/{$reviewId}")
            ->assertOk();
        $this->assertNull($worker->fresh()->rating);
    }

    public function test_public_directory_supports_trade_search_and_rating_filters(): void
    {
        $plumber = $this->makeWorker(null, 'plumber');
        $plumber->update(['full_name' => 'Alpha Plumbing', 'rating' => 4.9]);
        $electrician = $this->makeWorker(null, 'electrician');
        $electrician->update(['full_name' => 'Beta Electric', 'rating' => 4.2]);

        $this->getJson('/api/building-services?type=plumber')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $plumber->id);

        $this->getJson('/api/building-services?q=Beta')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $electrician->id);

        $this->getJson('/api/building-services?min_rating=4.5')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $plumber->id);
    }

    public function test_building_project_lane_is_bridged_to_the_services_taxonomy(): void
    {
        $serviceRoot = ServiceCategory::create([
            'name' => 'Building & Construction',
            'slug' => 'building',
            'sort_order' => 1,
        ]);
        $serviceChild = ServiceCategory::create([
            'name' => 'Masons, Carpenters, Plumbers & Electricians',
            'slug' => 'building-trades',
            'parent_id' => $serviceRoot->id,
            'sort_order' => 1,
        ]);
        $needRoot = NeedCategory::create([
            'name' => 'Building Services',
            'slug' => 'building-services',
            'icon' => 'hammer',
            'color' => '#F59E0B',
            'sort_order' => 2,
        ]);

        $this->seed(BuildingServicesTaxonomyBridgeSeeder::class);

        $this->assertSame($serviceRoot->id, $needRoot->fresh()->service_category_id);

        $trades = NeedCategory::where('slug', 'building-trades')->firstOrFail();
        $this->assertSame($needRoot->id, $trades->parent_id);
        $this->assertSame($serviceChild->id, $trades->service_category_id);
        $this->assertTrue($trades->is_active);
        $this->assertSame(9, NeedCategory::where('parent_id', $needRoot->id)->count());
    }
}
