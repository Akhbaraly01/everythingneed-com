<?php

namespace Modules\BuildingServices\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Core\Services\Contracts\AuditServiceInterface;
use Core\Services\Contracts\NotificationServiceInterface;
use Core\Services\Contracts\SignedStorageServiceInterface;
use Core\Support\Currencies;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\BuildingServices\Entities\BuildingBookingEvent;
use Modules\BuildingServices\Entities\BuildingServiceBooking;
use Modules\BuildingServices\Entities\EquipmentRental;
use Modules\BuildingServices\Entities\RentalBooking;
use Modules\BuildingServices\Entities\ServiceWorker;
use Modules\BuildingServices\Http\Resources\BuildingServiceBookingResource;
use Modules\BuildingServices\Http\Resources\ServiceWorkerResource;

class BuildingServiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['nullable', 'string', Rule::in(ServiceWorker::WORKER_TYPES)],
            'q' => ['nullable', 'string', 'max:120'],
            'min_rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
        ]);

        $services = ServiceWorker::approved()
            ->where('is_available', true)
            ->when($validated['type'] ?? null, fn ($q, $type) => $q->where('worker_type', $type))
            ->when($validated['q'] ?? null, function ($q, $term) {
                $q->where(function ($inner) use ($term) {
                    $inner->where('full_name', 'ilike', "%{$term}%")
                        ->orWhere('bio', 'ilike', "%{$term}%")
                        ->orWhere('worker_type', 'ilike', "%{$term}%");
                });
            })
            ->when($validated['min_rating'] ?? null, fn ($q, $rating) => $q->where('rating', '>=', $rating))
            ->orderByDesc('rating')
            ->get();

        return response()->json(['data' => ServiceWorkerResource::collection($services)]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'worker_type' => ['required', 'string', 'max:100', Rule::in(ServiceWorker::WORKER_TYPES)],
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'scheduled_time' => ['nullable', 'date_format:H:i'],
            'description' => ['nullable', 'string', 'max:1000'],
            'address' => ['required', 'string', 'max:500'],
            'service_category' => ['nullable', 'string', 'max:100'],
            // WorkerProfile links here with ?worker=<uuid>; honour an
            // explicitly chosen worker instead of auto-assigning any.
            'worker_id' => ['nullable', 'uuid', 'exists:service_workers,id'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'currency' => ['nullable', 'string', Rule::in(Currencies::SUPPORTED)],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $request->user();
        $idempotencyKey = $this->idempotencyKey($request, $validated);

        if ($idempotencyKey) {
            $existing = BuildingServiceBooking::where('user_id', $user->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return $this->bookingCreatedResponse($existing, 200, 'Service booking already recorded');
            }
        }

        $date = $validated['scheduled_date'];
        $time = $validated['scheduled_time'] ?? null;
        $workerId = $validated['worker_id'] ?? null;
        $currency = $validated['currency'] ?? Currencies::default();

        try {
            $booking = DB::transaction(function () use ($validated, $user, $date, $time, $workerId, $currency, $idempotencyKey) {
                // PostgreSQL advisory lock serialises bookings for the same
                // day. It is backed by the partial unique index in the
                // migration, so a race cannot create two active slots.
                $this->lockDate($date);

                $chosen = null;
                if ($workerId) {
                    $chosen = ServiceWorker::find($workerId);

                    if (! $chosen || ! $chosen->is_available || ! $chosen->isApproved() || ! $chosen->worksAt($date, $time)) {
                        throw new \DomainException('Selected worker is not available');
                    }

                    if ($validated['worker_type'] !== 'general'
                        && $chosen->worker_type !== $validated['worker_type']) {
                        throw new \DomainException('Selected worker does not match the requested worker type');
                    }

                    if ($this->workerHasClash($chosen->id, $date, $time)) {
                        throw new \DomainException('Selected worker is already booked for that slot');
                    }
                }

                $booking = BuildingServiceBooking::create([
                    'user_id' => $user->id,
                    'worker_id' => $chosen?->id,
                    'worker_type' => $validated['worker_type'],
                    'service_category' => $validated['service_category'] ?? 'general',
                    'scheduled_date' => $date,
                    'scheduled_time' => $time,
                    'description' => $validated['description'] ?? '',
                    'address' => $validated['address'],
                    'estimated_cost' => $validated['estimated_cost'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'currency' => $currency,
                    'idempotency_key' => $idempotencyKey,
                    'status' => 'pending',
                ]);

                $this->recordEvent($booking, $user, 'created', null, 'pending', [
                    'estimated_cost' => $booking->estimated_cost,
                    'currency' => $booking->currency,
                ]);

                if ($chosen) {
                    $this->recordEvent($booking, $user, 'assigned', 'pending', 'pending', [
                        'worker_id' => $chosen->id,
                        'auto' => false,
                    ]);
                } else {
                    // Spec 59: assignment is real - bind an available worker
                    // of the requested type who is free at that slot.
                    $worker = $this->findAvailableWorker(
                        $validated['worker_type'],
                        $date,
                        $time
                    );

                    if ($worker) {
                        $booking->update(['worker_id' => $worker->id]);
                        $this->recordEvent($booking, $user, 'assigned', 'pending', 'pending', [
                            'worker_id' => $worker->id,
                            'auto' => true,
                        ]);
                    }
                }

                return $booking->fresh(['worker']);
            });
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (QueryException $e) {
            if ($this->isUniqueViolation($e)) {
                if ($idempotencyKey) {
                    $existing = BuildingServiceBooking::where('user_id', $user->id)
                        ->where('idempotency_key', $idempotencyKey)
                        ->first();

                    if ($existing) {
                        return $this->bookingCreatedResponse($existing, 200, 'Service booking already recorded');
                    }
                }

                return response()->json(['message' => 'That slot has just been booked. Please choose another time.'], 422);
            }

            throw $e;
        }

        if ($booking->worker_id) {
            $this->notify(
                (string) $booking->user_id,
                'Worker assigned',
                "A worker was assigned to your {$booking->worker_type} booking.",
                $booking->id
            );
        }

        return $this->bookingCreatedResponse($booking);
    }

    /**
     * Assign (or reassign) a worker to a booking. The worker must exist, be
     * available and be free at the booking slot.
     */
    public function assignWorker(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'worker_id' => ['required', 'uuid', 'exists:service_workers,id'],
            'quoted_price' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
        ]);

        $booking = BuildingServiceBooking::with('worker')->find($id);
        if (! $booking) {
            return response()->json(['message' => 'Booking not found'], 404);
        }

        if (! $this->canAssign($request->user())) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if (in_array($booking->status, ['completed', 'cancelled'], true)) {
            return response()->json(['message' => "Cannot assign a {$booking->status} booking"], 422);
        }

        $worker = ServiceWorker::find($validated['worker_id']);
        if (! $worker->is_available || ! $worker->isApproved() || ! $worker->worksAt($booking->scheduled_date->toDateString(), $booking->scheduled_time)) {
            return response()->json(['message' => 'Worker is not available'], 422);
        }

        if ($booking->worker_type !== 'general' && $worker->worker_type !== $booking->worker_type) {
            return response()->json(['message' => 'Worker does not match this booking type'], 422);
        }

        $date = $booking->scheduled_date->toDateString();
        $time = $booking->scheduled_time;
        $user = $request->user();
        $oldWorkerId = $booking->worker_id;
        $oldQuote = $booking->quoted_price;

        try {
            $booking = DB::transaction(function () use ($booking, $worker, $validated, $date, $time, $user, $oldWorkerId, $oldQuote) {
                $this->lockDate($date);

                if ($this->workerHasClash($worker->id, $date, $time, $booking->id)) {
                    throw new \DomainException('Worker is already booked for that slot');
                }

                $newQuote = array_key_exists('quoted_price', $validated)
                    ? $validated['quoted_price']
                    : $oldQuote;

                $booking->update([
                    'worker_id' => $worker->id,
                    'quoted_price' => $newQuote,
                ]);

                if ((string) $oldWorkerId !== (string) $worker->id) {
                    $this->recordEvent($booking, $user, 'assigned', $booking->status, $booking->status, [
                        'worker_id' => $worker->id,
                        'previous_worker_id' => $oldWorkerId,
                    ]);
                }

                if ($newQuote !== null && (float) $newQuote !== (float) $oldQuote) {
                    $this->recordEvent($booking, $user, 'quote_updated', $booking->status, $booking->status, [
                        'quoted_price' => $newQuote,
                        'currency' => $booking->currency,
                    ]);
                }

                return $booking->fresh(['worker']);
            });
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (QueryException $e) {
            if ($this->isUniqueViolation($e)) {
                return response()->json(['message' => 'Worker is already booked for that slot'], 422);
            }

            throw $e;
        }

        if ((string) $oldWorkerId !== (string) $worker->id) {
            $this->notify(
                (string) $booking->user_id,
                'Worker assigned',
                "A worker was assigned to your {$booking->worker_type} booking.",
                $booking->id
            );
        }

        return response()->json([
            'message' => 'Worker assigned',
            'data' => new BuildingServiceBookingResource($booking),
        ]);
    }

    /** Advance a booking through its lifecycle (worker, owner or admin). */
    public function transition(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:confirmed,in_progress,completed,cancelled'],
            'completion_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $booking = BuildingServiceBooking::with('worker')->find($id);
        if (! $booking) {
            return response()->json(['message' => 'Booking not found'], 404);
        }

        if (! $this->canManage($request->user(), $booking, 'building_services.bookings.manage')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if (in_array($booking->status, ['completed', 'cancelled'], true)) {
            return response()->json(['message' => "Booking is already {$booking->status}"], 422);
        }

        if (! $this->transitionAllowed($request->user(), $booking, $validated['status'])) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($validated['status'] === 'completed' && mb_strlen(trim((string) ($validated['completion_note'] ?? ''))) < 10) {
            return response()->json(['message' => 'A completion note of at least 10 characters is required'], 422);
        }

        $from = $booking->status;
        $attributes = ['status' => $validated['status']];
        $metadata = ['by_role' => $this->actorRole($request->user(), $booking)];

        if ($validated['status'] === 'completed') {
            $attributes['completed_at'] = now();
            if (! empty($validated['completion_note'])) {
                $attributes['completion_note'] = $validated['completion_note'];
                $metadata['completion_note'] = $validated['completion_note'];
            }
        }

        $booking->update($attributes);
        if ($validated['status'] === 'completed' && $booking->worker_id) {
            ServiceWorker::whereKey($booking->worker_id)->increment('completed_jobs');
        }
        $this->recordEvent($booking, $request->user(), 'status_changed', $from, $validated['status'], $metadata);

        $this->notify(
            (string) $booking->user_id,
            'Booking updated',
            "Your {$booking->worker_type} booking is now {$validated['status']}.",
            $booking->id
        );

        return response()->json([
            'message' => "Booking {$validated['status']}",
            'data' => new BuildingServiceBookingResource($booking->fresh(['worker'])),
        ]);
    }

    public function acceptCompletion(Request $request, string $id): JsonResponse
    {
        $booking = BuildingServiceBooking::with('worker')->find($id);
        if (! $booking) {
            return response()->json(['message' => 'Booking not found'], 404);
        }

        if ((string) $booking->user_id !== (string) $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($booking->status !== 'completed') {
            return response()->json(['message' => 'Only completed bookings can be accepted'], 422);
        }

        if ($booking->customer_accepted_at !== null) {
            return response()->json(['message' => 'Completion was already accepted'], 422);
        }

        $booking->update(['customer_accepted_at' => now()]);
        $this->recordEvent($booking, $request->user(), 'customer_accepted', 'completed', 'completed');

        if ($booking->worker_id) {
            $workerUserId = ServiceWorker::whereKey($booking->worker_id)->value('user_id');
            if ($workerUserId) {
                $this->notify(
                    (string) $workerUserId,
                    'Completion accepted',
                    "The customer accepted your {$booking->worker_type} work.",
                    $booking->id
                );
            }
        }

        return response()->json([
            'message' => 'Completion accepted',
            'data' => new BuildingServiceBookingResource($booking->fresh(['worker'])),
        ]);
    }

    private function findAvailableWorker(?string $workerType, ?string $date, ?string $time): ?ServiceWorker
    {
        $query = ServiceWorker::approved()
            ->where('is_available', true)
            ->when($workerType, fn ($q) => $q->where('worker_type', $workerType))
            ->orderBy('id');

        foreach ($query->get() as $worker) {
            if ($worker->worksAt($date, $time) && ! $this->workerHasClash($worker->id, $date, $time)) {
                return $worker;
            }
        }

        return null;
    }

    /**
     * A worker is busy if they have an active booking on the same date. When
     * a time is supplied, unknown-time bookings also block the slot.
     */
    private function workerHasClash(string $workerId, ?string $date, ?string $time, ?string $excludeId = null): bool
    {
        if (! $date) {
            return false;
        }

        return BuildingServiceBooking::query()
            ->where('worker_id', $workerId)
            ->whereDate('scheduled_date', $date)
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->when($time !== null, fn ($q) => $q->where(function ($w) use ($time) {
                $w->whereNull('scheduled_time')->orWhere('scheduled_time', $time);
            }))
            ->exists();
    }

    private function lockDate(string $date): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['building-service-date:'.$date]);
    }

    private function recordEvent(
        BuildingServiceBooking $booking,
        $actor,
        string $action,
        ?string $from,
        ?string $to,
        array $metadata = []
    ): void {
        BuildingBookingEvent::create([
            'building_service_booking_id' => $booking->id,
            'actor_id' => $actor?->id,
            'action' => $action,
            'from_status' => $from,
            'to_status' => $to,
            'metadata' => $metadata,
        ]);
    }

    private function idempotencyKey(Request $request, array $validated): ?string
    {
        $key = $validated['idempotency_key'] ?? $request->header('Idempotency-Key');

        if (! is_string($key)) {
            return null;
        }

        $key = trim($key);

        return $key === '' ? null : mb_substr($key, 0, 100);
    }

    private function bookingCreatedResponse(BuildingServiceBooking $booking, int $status = 201, string $message = 'Service booked successfully'): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'data' => [
                'id' => $booking->id,
                'worker_assigned' => $booking->worker_id !== null,
                'worker_id' => $booking->worker_id,
            ],
        ], $status);
    }

    /**
     * Public equipment rental catalogue: active, available items only.
     */
    public function equipmentIndex(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:100'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $query = EquipmentRental::where('status', EquipmentRental::STATUS_ACTIVE)
            ->where('is_available', true)
            ->when($validated['category'] ?? null, fn ($q, $c) => $q->where('category', $c))
            ->when($validated['q'] ?? null, function ($q, $term) {
                $q->where('name', 'ilike', "%{$term}%")
                    ->orWhere('description', 'ilike', "%{$term}%");
            })
            ->orderBy('name');

        return response()->json([
            'data' => $query->get(),
        ]);
    }

    public function equipmentShow(string $id): JsonResponse
    {
        $equipment = EquipmentRental::find($id);
        if (! $equipment) {
            return response()->json(['message' => 'Equipment not found'], 404);
        }

        return response()->json(['data' => $equipment]);
    }

    /**
     * Reserve equipment for a date range. Overlap is rejected at the
     * application layer and backed by a partial unique index so concurrent
     * double-booking cannot slip through.
     */
    public function rentEquipment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'equipment_id' => ['required', 'uuid', 'exists:equipment_rentals,id'],
            'rental_start_date' => ['required', 'date', 'after_or_equal:today'],
            'rental_end_date' => ['required', 'date', 'after:rental_start_date'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        $equipment = EquipmentRental::find($validated['equipment_id']);
        if (! $equipment->is_available || $equipment->status !== EquipmentRental::STATUS_ACTIVE) {
            return response()->json(['message' => 'Equipment is not available for rental'], 422);
        }

        $quantity = $validated['quantity'] ?? 1;
        if ($quantity > $equipment->stock_quantity) {
            return response()->json(['message' => 'Requested quantity exceeds available stock'], 422);
        }

        $start = $validated['rental_start_date'];
        $end = $validated['rental_end_date'];
        $days = (int) Carbon::parse($start)->diffInDays(Carbon::parse($end)) + 1;

        if ($equipment->isBookedFor($start, $end)) {
            return response()->json(['message' => 'Equipment is already booked for those dates'], 422);
        }

        $idempotencyKey = $validated['idempotency_key'] ?? null;
        if ($idempotencyKey) {
            $existing = RentalBooking::where('user_id', $request->user()->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return response()->json([
                    'message' => 'Rental already reserved',
                    'data' => new RentalBookingResource($existing),
                ], 200);
            }
        }

        $booking = DB::transaction(function () use ($request, $equipment, $quantity, $start, $end, $days, $idempotencyKey) {
            return RentalBooking::create([
                'user_id' => $request->user()->id,
                'equipment_id' => $equipment->id,
                'rental_start_date' => $start,
                'rental_end_date' => $end,
                'quantity' => $quantity,
                'unit_price_per_day' => $equipment->price_per_day,
                'deposit_per_unit' => $equipment->deposit,
                'total_price' => round((float) $equipment->price_per_day * $days * $quantity, 2),
                'currency' => $validated['currency'] ?? Currencies::default(),
                'status' => RentalBooking::STATUS_PENDING,
                'idempotency_key' => $idempotencyKey,
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        return response()->json([
            'message' => 'Equipment reserved',
            'data' => new RentalBookingResource($booking->fresh(['equipment'])),
        ], 201);
    }

    public function myRentals(Request $request): JsonResponse
    {
        $rentals = RentalBooking::with('equipment')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['data' => RentalBookingResource::collection($rentals)]);
    }

    /**
     * Transition a rental booking: confirm → active → returned, or cancel.
     * Only the booking owner may transition; admin may override.
     */
    public function rentalTransition(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(RentalBooking::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $booking = RentalBooking::with('equipment')->find($id);
        if (! $booking) {
            return response()->json(['message' => 'Rental booking not found'], 404);
        }

        $isOwner = (string) $booking->user_id === (string) $request->user()->id;
        $isAdmin = $this->isAdmin($request, 'building_services.overview.view');
        if (! $isOwner && ! $isAdmin) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $from = $booking->status;
        $target = $validated['status'];

        $allowed = [
            [RentalBooking::STATUS_PENDING, RentalBooking::STATUS_CONFIRMED],
            [RentalBooking::STATUS_CONFIRMED, RentalBooking::STATUS_ACTIVE],
            [RentalBooking::STATUS_ACTIVE, RentalBooking::STATUS_RETURNED],
            [RentalBooking::STATUS_PENDING, RentalBooking::STATUS_CANCELLED],
            [RentalBooking::STATUS_CONFIRMED, RentalBooking::STATUS_CANCELLED],
            [RentalBooking::STATUS_ACTIVE, RentalBooking::STATUS_CANCELLED],
        ];

        if (! in_array([$from, $target], $allowed, true)) {
            return response()->json(['message' => "Cannot move rental from {$from} to {$target}"], 422);
        }

        $booking->update(['status' => $target]);

        $this->recordRentalEvent($booking, $request->user(), 'status_changed', $from, $target, [
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($target === RentalBooking::STATUS_RETURNED && $booking->equipment_id) {
            $booking->equipment->increment('stock_quantity');
        }

        $this->notify(
            (string) $booking->user_id,
            'Rental updated',
            "Your equipment rental is now {$target}.",
            $booking->id
        );

        return response()->json([
            'message' => "Rental {$target}",
            'data' => new RentalBookingResource($booking->fresh(['equipment'])),
        ]);
    }

    /**
     * Admin equipment catalogue moderation: list all equipment with optional
     * status filter, gated by building_services.workers.manage.
     */
    public function adminEquipment(Request $request): JsonResponse
    {
        if (! $this->isAdmin($request, 'building_services.workers.manage')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'status' => ['nullable', 'string', 'in:all,'.implode(',', EquipmentRental::STATUSES)],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $query = EquipmentRental::query();
        $status = $validated['status'] ?? 'all';
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if (is_string($validated['search'] ?? null) && $validated['search'] !== '') {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('category', 'ilike', "%{$search}%");
            });
        }

        $paginator = $query->orderByDesc('created_at')->paginate(20);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Admin equipment status transition: approve, suspend for maintenance,
     * or retire. Owner cannot self-moderate.
     */
    public function adminEquipmentTransition(Request $request, string $id): JsonResponse
    {
        if (! $this->isAdmin($request, 'building_services.workers.manage')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(EquipmentRental::STATUSES)],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $equipment = EquipmentRental::find($id);
        if (! $equipment) {
            return response()->json(['message' => 'Equipment not found'], 404);
        }

        $previous = $equipment->status;
        $equipment->update([
            'status' => $validated['status'],
            'is_available' => $validated['status'] === EquipmentRental::STATUS_ACTIVE,
        ]);

        if ($validated['status'] === EquipmentRental::STATUS_ACTIVE) {
            $equipment->update(['approved_at' => now()]);
        }

        try {
            app(AuditServiceInterface::class)->log([
                'action' => 'equipment_moderated',
                'entity_type' => 'equipment_rental',
                'entity_id' => $equipment->id,
                'performed_by' => $request->user()?->id,
                'old_values' => ['status' => $previous],
                'new_values' => ['status' => $validated['status'], 'note' => $validated['note'] ?? null],
            ]);
        } catch (\Throwable) {
            // Audit failures must not block moderation.
        }

        return response()->json([
            'message' => "Equipment {$validated['status']}",
            'data' => $equipment->fresh(),
        ]);
    }

    private function recordRentalEvent(RentalBooking $booking, $actor, string $action, ?string $from, ?string $to, array $metadata = []): void
    {
        try {
            app(AuditServiceInterface::class)->log([
                'action' => $action,
                'entity_type' => 'rental_booking',
                'entity_id' => $booking->id,
                'performed_by' => $actor?->id,
                'old_values' => ['status' => $from],
                'new_values' => ['status' => $to],
            ]);
        } catch (\Throwable) {
            // Audit failures must not block rental mutations.
        }
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        return (string) $e->getCode() === '23505'
            || str_contains(strtolower($e->getMessage()), 'duplicate key');
    }

    private function isOwner($user, BuildingServiceBooking $booking): bool
    {
        return (string) $booking->user_id === (string) $user->id;
    }

    private function isAssignedWorker($user, BuildingServiceBooking $booking): bool
    {
        if (! $booking->worker_id) {
            return false;
        }

        return ServiceWorker::where('id', $booking->worker_id)
            ->where('user_id', $user->id)
            ->exists();
    }

    private function isAdmin($user, string $permission): bool
    {
        if (method_exists($user, 'hasPermission') && $user->hasPermission($permission)) {
            return true;
        }

        if (method_exists($user, 'hasRole')) {
            foreach (['super_admin', 'administrator', 'building_admin'] as $role) {
                if ($user->hasRole($role)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function actorRole($user, BuildingServiceBooking $booking): string
    {
        if ($this->isOwner($user, $booking)) {
            return 'owner';
        }

        if ($this->isAssignedWorker($user, $booking)) {
            return 'worker';
        }

        return 'admin';
    }

    private function canView($user, BuildingServiceBooking $booking): bool
    {
        return $this->isOwner($user, $booking)
            || $this->isAssignedWorker($user, $booking)
            || $this->isAdmin($user, 'building_services.bookings.view');
    }

    /**
     * Assignment and quoting are operator actions. Customers may choose a
     * worker while creating the booking, but cannot reassign or price it
     * afterwards.
     */
    private function canAssign($user): bool
    {
        return $this->isAdmin($user, 'building_services.workers.manage');
    }

    /**
     * Owner and worker keep self-service, but workers may not cancel a job.
     * Admins can advance/cancel any non-terminal booking.
     */
    private function canManage($user, BuildingServiceBooking $booking, string $permission): bool
    {
        return $this->isOwner($user, $booking)
            || $this->isAssignedWorker($user, $booking)
            || $this->isAdmin($user, $permission);
    }

    private function transitionAllowed($user, BuildingServiceBooking $booking, string $target): bool
    {
        if ($this->isAdmin($user, 'building_services.bookings.manage')) {
            return true;
        }

        $from = $booking->status;

        if ($this->isOwner($user, $booking)) {
            return in_array([$from, $target], [
                ['pending', 'confirmed'],
                ['confirmed', 'in_progress'],
                ['in_progress', 'completed'],
                ['pending', 'cancelled'],
                ['confirmed', 'cancelled'],
                ['in_progress', 'cancelled'],
            ], true);
        }

        if ($this->isAssignedWorker($user, $booking)) {
            return in_array([$from, $target], [
                ['pending', 'confirmed'],
                ['confirmed', 'in_progress'],
                ['in_progress', 'completed'],
            ], true);
        }

        return false;
    }

    /** Spec 50 transactional fan-out; best-effort, never breaks booking. */
    private function notify(string $userId, string $title, string $message, ?string $relatedId = null): void
    {
        try {
            app(NotificationServiceInterface::class)
                ->notify($userId, $title, $message, 'booking', $relatedId);
        } catch (\Throwable) {
        }
    }

    public function myBookings(Request $request): JsonResponse
    {
        $bookings = BuildingServiceBooking::with('worker')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['data' => BuildingServiceBookingResource::collection($bookings)]);
    }

    public function myJobs(Request $request): JsonResponse
    {
        $workerIds = ServiceWorker::where('user_id', $request->user()->id)->pluck('id');

        $bookings = BuildingServiceBooking::with('worker')
            ->whereIn('worker_id', $workerIds)
            ->orderByDesc('scheduled_date')
            ->get();

        return response()->json(['data' => BuildingServiceBookingResource::collection($bookings)]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $booking = BuildingServiceBooking::with(['worker', 'events.actor'])->find($id);

        if (! $booking) {
            return response()->json(['message' => 'Booking not found'], 404);
        }

        if (! $this->canView($request->user(), $booking)) {
            return response()->json(['message' => 'Booking not found'], 404);
        }

        return response()->json(['data' => new BuildingServiceBookingResource($booking)]);
    }

    public function worker(string $id): JsonResponse
    {
        $worker = ServiceWorker::approved()->find($id);
        if (! $worker) {
            return response()->json(['message' => 'Worker not found'], 404);
        }

        return response()->json(['data' => new ServiceWorkerResource($worker)]);
    }

    public function workers(Request $request): JsonResponse
    {
        $query = ServiceWorker::approved();

        if ($type = $request->get('type')) {
            $query->where('worker_type', $type);
        }

        $workers = $query->where('is_available', true)->limit(20)->get();

        return response()->json(['data' => ServiceWorkerResource::collection($workers)]);
    }

    /**
     * Provider self-registration. New workers stay off the public directory
     * and cannot be assigned until an operator approves them.
     */
    public function registerWorker(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'worker_type' => ['required', 'string', Rule::in(ServiceWorker::WORKER_TYPES)],
            'bio' => ['nullable', 'string', 'max:1000'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:70'],
        ]);

        $user = $request->user();
        if (ServiceWorker::where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'You already have a building-services provider profile'], 422);
        }

        $worker = ServiceWorker::create([
            'user_id' => $user->id,
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'],
            'worker_type' => $validated['worker_type'],
            'bio' => $validated['bio'] ?? null,
            'hourly_rate' => $validated['hourly_rate'] ?? null,
            'experience_years' => $validated['experience_years'] ?? null,
            'is_available' => false,
            'verification_status' => ServiceWorker::VERIFICATION_PENDING,
        ]);

        return response()->json([
            'message' => 'Provider registration submitted for review',
            'data' => new ServiceWorkerResource($worker),
        ], 201);
    }

    public function workerProfile(Request $request): JsonResponse
    {
        $worker = ServiceWorker::where('user_id', $request->user()->id)->first();
        if (! $worker) {
            return response()->json(['message' => 'No provider profile found'], 404);
        }

        return response()->json(['data' => new ServiceWorkerResource($worker)]);
    }

    public function updateAvailability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'is_available' => ['required', 'boolean'],
            'availability_days' => ['sometimes', 'nullable', 'array', 'max:7'],
            'availability_days.*' => ['integer', 'between:0,6', 'distinct'],
            'availability_start' => ['sometimes', 'nullable', 'date_format:H:i', 'required_with:availability_end'],
            'availability_end' => ['sometimes', 'nullable', 'date_format:H:i', 'required_with:availability_start', 'after:availability_start'],
        ]);

        $worker = ServiceWorker::where('user_id', $request->user()->id)->first();
        if (! $worker) {
            return response()->json(['message' => 'No provider profile found'], 404);
        }

        $attributes = ['is_available' => $validated['is_available']];

        if (array_key_exists('availability_days', $validated)) {
            $attributes['availability_days'] = array_values(array_map('intval', $validated['availability_days'] ?? []));
        }
        if (array_key_exists('availability_start', $validated)) {
            $attributes['availability_start'] = $validated['availability_start'];
        }
        if (array_key_exists('availability_end', $validated)) {
            $attributes['availability_end'] = $validated['availability_end'];
        }

        $worker->update($attributes);

        return response()->json([
            'message' => 'Availability updated',
            'data' => new ServiceWorkerResource($worker),
        ]);
    }

    public function uploadVerificationDocument(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'document' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp'],
        ]);

        $worker = ServiceWorker::where('user_id', $request->user()->id)->first();
        if (! $worker) {
            return response()->json(['message' => 'No provider profile found'], 404);
        }

        $file = $validated['document'];
        $extension = strtolower((string) ($file->extension() ?: $file->getClientOriginalExtension() ?: 'bin'));
        $path = $file->storeAs(
            'building-workers/'.$worker->id,
            Str::uuid().'.'.$extension,
            'local',
        );

        if ($path === false) {
            return response()->json(['message' => 'Could not store the document'], 500);
        }

        $attributes = [
            'verification_document_path' => $path,
            'verification_document_name' => $file->getClientOriginalName(),
            'verification_document_mime' => $file->getClientMimeType(),
            'verification_document_size' => $file->getSize(),
        ];

        if ($worker->verification_status === ServiceWorker::VERIFICATION_REJECTED) {
            $attributes += [
                'verification_status' => ServiceWorker::VERIFICATION_PENDING,
                'verification_note' => null,
                'verified_at' => null,
                'verified_by' => null,
                'is_available' => false,
            ];
        }

        $worker->update($attributes);

        return response()->json([
            'message' => 'Verification document uploaded',
            'data' => new ServiceWorkerResource($worker),
        ], 201);
    }

    public function adminStats(Request $request): JsonResponse
    {
        if (! $this->isAdmin($request->user(), 'building_services.overview.view')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $counts = BuildingServiceBooking::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total);

        $completed = (int) ($counts['completed'] ?? 0);
        $accepted = BuildingServiceBooking::whereNotNull('customer_accepted_at')->count();

        return response()->json([
            'data' => [
                'total' => (int) $counts->sum(),
                'by_status' => $counts,
                'active' => (int) ($counts['pending'] ?? 0) + (int) ($counts['confirmed'] ?? 0) + (int) ($counts['in_progress'] ?? 0),
                'completed' => $completed,
                'cancelled' => (int) ($counts['cancelled'] ?? 0),
                'accepted' => $accepted,
                'acceptance_rate' => $completed > 0 ? round(($accepted / $completed) * 100, 1) : 0.0,
                'top_workers' => ServiceWorker::approved()
                    ->orderByDesc('completed_jobs')
                    ->limit(5)
                    ->get(['id', 'full_name', 'worker_type', 'completed_jobs', 'rating'])
                    ->map(fn (ServiceWorker $worker) => [
                        'id' => $worker->id,
                        'full_name' => $worker->full_name,
                        'worker_type' => $worker->worker_type,
                        'completed_jobs' => (int) $worker->completed_jobs,
                        'rating' => $worker->rating,
                    ]),
            ],
        ]);
    }

    public function adminWorkers(Request $request): JsonResponse
    {
        if (! $this->canAssign($request->user())) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'status' => ['nullable', 'string', 'in:all,'.implode(',', ServiceWorker::VERIFICATION_STATUSES)],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $query = ServiceWorker::with('user')->orderByDesc('created_at');
        $status = $validated['status'] ?? 'all';
        if ($status !== 'all') {
            $query->where('verification_status', $status);
        }

        if (is_string($validated['search'] ?? null) && $validated['search'] !== '') {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'ilike', "%{$search}%")
                    ->orWhere('phone', 'ilike', "%{$search}%")
                    ->orWhere('worker_type', 'ilike', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'ilike', "%{$search}%"));
            });
        }

        $paginator = $query->paginate(20);

        return response()->json([
            'data' => collect($paginator->items())->map(fn (ServiceWorker $worker) => [
                'id' => $worker->id,
                'full_name' => $worker->full_name,
                'phone' => $worker->phone,
                'worker_type' => $worker->worker_type,
                'verification_status' => $worker->verification_status,
                'verification_note' => $worker->verification_note,
                'is_available' => (bool) $worker->is_available,
                'verified_at' => $worker->verified_at,
                'created_at' => $worker->created_at,
                'verification_document_name' => $worker->verification_document_name,
                'verification_document_url' => $worker->verification_document_path
                    ? app(SignedStorageServiceInterface::class)->generateSignedUrl(
                        $worker->verification_document_path,
                        'local',
                        30,
                        ['entity_type' => 'worker_verification', 'entity_id' => $worker->id],
                    )
                    : null,
                'user' => $worker->user ? [
                    'id' => $worker->user->id,
                    'name' => $worker->user->name,
                    'email' => $worker->user->email,
                ] : null,
            ]),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function verifyWorker(Request $request, string $id): JsonResponse
    {
        if (! $this->canAssign($request->user())) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([
                ServiceWorker::VERIFICATION_APPROVED,
                ServiceWorker::VERIFICATION_REJECTED,
                ServiceWorker::VERIFICATION_SUSPENDED,
            ])],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $worker = ServiceWorker::find($id);
        if (! $worker) {
            return response()->json(['message' => 'Worker not found'], 404);
        }

        $approved = $validated['status'] === ServiceWorker::VERIFICATION_APPROVED;
        $worker->update([
            'verification_status' => $validated['status'],
            'verification_note' => $validated['note'] ?? null,
            'verified_at' => $approved ? now() : null,
            'verified_by' => $request->user()->id,
            'is_available' => $approved,
        ]);

        return response()->json([
            'message' => 'Worker verification updated',
            'data' => [
                'id' => $worker->id,
                'full_name' => $worker->full_name,
                'verification_status' => $worker->verification_status,
                'is_available' => (bool) $worker->is_available,
                'verified_at' => $worker->verified_at,
            ],
        ]);
    }

    public function bookings(Request $request): JsonResponse
    {
        return $this->myBookings($request);
    }

    public function booking(Request $request, string $id): JsonResponse
    {
        $booking = BuildingServiceBooking::with(['worker', 'events.actor'])->find($id);

        if (! $booking) {
            return response()->json(['message' => 'Booking not found'], 404);
        }

        if (! $this->canView($request->user(), $booking)) {
            return response()->json(['message' => 'Booking not found'], 404);
        }

        return response()->json(['data' => new BuildingServiceBookingResource($booking)]);
    }
}
