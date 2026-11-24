<?php

namespace Modules\Rides\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Rides\Entities\Ride;
use Modules\Rides\Entities\Driver;
use Core\Exceptions\NotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RideController extends Controller
{
    /**
     * N-38: public fare estimate before booking. Stateless â€” computes a
     * Â±band range from coordinates; never persists and never binds the
     * final fare (drivers confirm that on completion).
     */
    public function estimate(\Illuminate\Http\Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pickup_lat' => ['required', 'numeric', 'between:-90,90'],
            'pickup_lng' => ['required', 'numeric', 'between:-180,180'],
            'dropoff_lat' => ['required', 'numeric', 'between:-90,90'],
            'dropoff_lng' => ['required', 'numeric', 'between:-180,180'],
            'ride_type' => ['nullable', 'string', 'in:economy,standard,fast,drop,premium'],
        ]);

        $estimate = \Modules\Rides\Services\FareEstimator::estimate(
            (float) $validated['pickup_lat'],
            (float) $validated['pickup_lng'],
            (float) $validated['dropoff_lat'],
            (float) $validated['dropoff_lng'],
            $validated['ride_type'] ?? 'economy',
        );

        return response()->json([
            'data' => $estimate,
        ]);
    }

    public function requestRide(Request $request): JsonResponse
    {
        $hasCoordinates = collect(['pickup_lat', 'pickup_lng', 'dropoff_lat', 'dropoff_lng'])
            ->contains(fn (string $key) => $request->filled($key));

        if ($hasCoordinates) {
            // Geocoded ride booking (RideBooking page): coordinates and a
            // class are mandatory so fares and matching can be computed.
            $validated = $request->validate([
                'pickup_address' => 'required|string|max:500',
                'pickup_lat' => 'required|numeric|between:-90,90',
                'pickup_lng' => 'required|numeric|between:-180,180',
                'dropoff_address' => 'required|string|max:500',
                'dropoff_lat' => 'required|numeric|between:-90,90',
                'dropoff_lng' => 'required|numeric|between:-180,180',
                'ride_type' => 'required|string|in:economy,standard,fast,drop,premium',
                // The vehicle the rider picked on the booking page.
                // /api/rides/available hands out driver rows, so this id
                // identifies the driver whose car was chosen - the request
                // is bound to that driver instead of being dropped.
                'vehicle_id' => 'nullable|string|max:64',
                // The transport vertical this ride belongs to.
                'service_type' => 'nullable|string|max:50',
                // N-37 scheduled rides: optional future timestamp, max 30 days out.
                'scheduled_for' => 'nullable|date|after:now|before:' . now()->addDays(30)->toIso8601String(),
            ]);

            $driver = null;
            if (($validated['vehicle_id'] ?? '') !== '') {
                $driver = Driver::where('id', $validated['vehicle_id'])
                    ->where('is_available', true)
                    ->first();

                if (!$driver) {
                    return response()->json([
                        'message' => 'The selected vehicle is no longer available. Please choose another vehicle.',
                    ], 422);
                }
            }

            $ride = Ride::create([
                'user_id' => $request->user()->id,
                'pickup_address' => $validated['pickup_address'],
                'pickup_lat' => $validated['pickup_lat'],
                'pickup_lng' => $validated['pickup_lng'],
                'dropoff_address' => $validated['dropoff_address'],
                'dropoff_lat' => $validated['dropoff_lat'],
                'dropoff_lng' => $validated['dropoff_lng'],
                'scheduled_for' => $validated['scheduled_for'] ?? null,
                // The chosen driver and their vehicle class are recorded so
                // the rider sees who the request went to and the driver sees
                // the request in their own ride list.
                'driver_id' => $driver?->id,
                'assigned_vehicle_id' => $driver?->vehicle?->id,
                'vehicle_type' => $driver?->vehicle_type,
                'service_type' => $validated['service_type'] ?? null,
                'status' => 'requested',
            ]);
        } else {
            // Address-only quote request (Custom Transport Request page): no
            // coordinates because our team finds the provider and quotes the
            // price. The request details must persist rather than being
            // silently discarded.
            $validated = $request->validate([
                'pickup_address' => 'required|string|max:500',
                'dropoff_address' => 'required|string|max:500',
                'vehicle_type' => 'nullable|string|max:50',
                'description' => 'nullable|string|max:2000',
                'scheduled_date' => 'nullable|date|after_or_equal:today',
                'scheduled_for' => 'nullable|date|after:now|before:' . now()->addDays(30)->toIso8601String(),
                'service_type' => 'nullable|string|max:50',
            ]);

            $ride = Ride::create([
                'user_id' => $request->user()->id,
                'pickup_address' => $validated['pickup_address'],
                'dropoff_address' => $validated['dropoff_address'],
                'description' => $validated['description'] ?? null,
                'vehicle_type' => $validated['vehicle_type'] ?? null,
                'service_type' => $validated['service_type'] ?? null,
                'scheduled_for' => $validated['scheduled_for']
                    ?? ($validated['scheduled_date'] ?? null),
                'status' => 'requested',
            ]);
        }

        \Modules\Rides\Services\TransportBookingService::recordEvent(
            $ride,
            (string) $request->user()->id,
            'requested',
            null,
            Ride::STATUS_REQUESTED,
            [
                'service_type' => $ride->service_type,
                'vehicle_type' => $ride->vehicle_type,
            ],
        );

        return response()->json([
            'message' => 'Ride requested successfully',
            'data' => $ride,
        ], 201);
    }

    public function acceptRide(Request $request, string $rideId): JsonResponse
    {
        return response()->json(\Illuminate\Support\Facades\DB::transaction(function () use ($request, $rideId) {
            $driver = Driver::where('user_id', $request->user()->id)->first();

            if (!$driver) {
                abort(response()->json(['message' => 'Not a registered driver'], 403));
            }

            $ride = Ride::where('id', $rideId)->lockForUpdate()->first();

            if (!$ride) {
                throw new NotFoundException('Ride', $rideId);
            }

            if ((string) $ride->user_id === (string) $request->user()->id) {
                abort(response()->json(['message' => 'You cannot accept your own ride'], 403));
            }

            if ($ride->status !== 'requested') {
                abort(response()->json(['message' => 'Ride is no longer available'], 409));
            }

            // A ride booked against a chosen vehicle belongs to that driver.
            // Requests without a chosen vehicle stay open to the first
            // driver who accepts them.
            if ($ride->driver_id && (string) $ride->driver_id !== (string) $driver->id) {
                abort(response()->json(['message' => 'This ride was requested for another driver'], 409));
            }

            \Modules\Rides\Services\TransportBookingService::transition(
                $ride,
                Ride::STATUS_ACCEPTED,
                (string) $request->user()->id,
                'accepted',
                [
                    'driver_id' => $driver->id,
                    // The vehicle that will actually serve the ride.
                    'assigned_vehicle_id' => $ride->assigned_vehicle_id ?? $driver->vehicle?->id,
                ],
            );

            $this->notify(
                (string) $ride->user_id,
                'Driver accepted your ride',
                'Your ride request was accepted. The driver is on the way.',
                $ride->id
            );

            return [
                'message' => 'Ride accepted successfully',
                'data' => $ride->fresh(),
            ];
        }));
    }

    /** Driver marks an accepted ride completed (fare is confirmed, not estimated). */
    public function completeRide(Request $request, string $rideId): JsonResponse
    {
        $driver = Driver::where('user_id', $request->user()->id)->first();

        if (!$driver) {
            return response()->json(['message' => 'Not a registered driver'], 403);
        }

        $ride = Ride::where('id', $rideId)->where('driver_id', $driver->id)->first();

        if (!$ride) {
            throw new NotFoundException('Ride', $rideId);
        }

        if (!in_array($ride->status, [Ride::STATUS_ACCEPTED, Ride::STATUS_IN_PROGRESS], true)) {
            return response()->json(['message' => "Ride cannot be completed from status '{$ride->status}'"], 422);
        }

        $validated = $request->validate([
            'fare' => ['nullable', 'numeric', 'min:0'],
            'distance_km' => ['nullable', 'numeric', 'min:0'],
            'duration_minutes' => ['nullable', 'integer', 'min:0'],
        ]);

        \Modules\Rides\Services\TransportBookingService::transition(
            $ride,
            Ride::STATUS_COMPLETED,
            (string) $request->user()->id,
            'completed',
            [
                'fare' => $validated['fare'] ?? $ride->fare,
                'distance_km' => $validated['distance_km'] ?? $ride->distance_km,
                'duration_minutes' => $validated['duration_minutes'] ?? $ride->duration_minutes,
                'completed_at' => now(),
            ],
            ['fare' => $validated['fare'] ?? $ride->fare],
        );

        $driver->increment('total_rides');

        $this->notify(
            (string) $ride->user_id,
            'Ride completed',
            'Your ride is complete. Thank you for riding with us.',
            $ride->id
        );

        return response()->json([
            'message' => 'Ride completed',
            'data' => $ride->fresh(),
        ]);
    }

    /** Rider (requested) or driver (accepted) cancels a ride. */
    public function cancelRide(Request $request, string $rideId): JsonResponse
    {
        $ride = Ride::where('id', $rideId)->first();

        if (!$ride) {
            throw new NotFoundException('Ride', $rideId);
        }

        $isRider = (string) $ride->user_id === (string) $request->user()->id;
        $isDriver = $ride->driver_id && Driver::where('id', $ride->driver_id)
            ->where('user_id', $request->user()->id)
            ->exists();

        if (!$isRider && !$isDriver) {
            return response()->json(['message' => 'You do not have access to this ride'], 403);
        }

        if (!in_array($ride->status, [Ride::STATUS_REQUESTED, Ride::STATUS_ACCEPTED], true)) {
            return response()->json(['message' => "Ride cannot be cancelled from status '{$ride->status}'"], 422);
        }

        \Modules\Rides\Services\TransportBookingService::transition(
            $ride,
            Ride::STATUS_CANCELLED,
            (string) $request->user()->id,
            'cancelled',
            ['cancelled_at' => now(), 'cancelled_by' => $isRider ? 'customer' : 'driver'],
        );

        return response()->json([
            'message' => 'Ride cancelled',
            'data' => $ride->fresh(),
        ]);
    }

    /** Spec 50 transactional fan-out; best-effort, never breaks rides. */
    private function notify(string $userId, string $title, string $message, ?string $relatedId = null): void
    {
        try {
            app(\Core\Services\Contracts\NotificationServiceInterface::class)
                ->notify($userId, $title, $message, 'booking', $relatedId);
        } catch (\Throwable) {
        }
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $ride = Ride::with(['driver', 'vehicle', 'user', 'events' => fn ($q) => $q->orderBy('created_at')])->find($id);

        if (!$ride) {
            throw new NotFoundException('Ride', $id);
        }

        $isOwner = $ride->user_id === $request->user()->id;
        $isDriver = $ride->driver && Driver::where('id', $ride->driver_id)
            ->where('user_id', $request->user()->id)
            ->exists();

        if (!$isOwner && !$isDriver) {
            return response()->json(['message' => 'You do not have access to this ride'], 403);
        }

        return response()->json(['data' => $ride]);
    }

    public function myRides(Request $request): JsonResponse
    {
        $rides = Ride::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'data' => $rides->items(),
            'meta' => [
                'current_page' => $rides->currentPage(),
                'last_page' => $rides->lastPage(),
                'per_page' => $rides->perPage(),
                'total' => $rides->total(),
            ],
        ]);
    }

    /**
     * Nearby available drivers (compat endpoint). Fares are confirmed by the
     * driver on accept - this endpoint never invents a price.
     */
    public function available(Request $request): JsonResponse
    {
        $drivers = \Modules\Rides\Entities\Driver::where('is_available', true)
            ->limit(10)
            ->get()
            ->map(fn ($d) => [
                'id' => $d->id,
                'driver' => [
                    'full_name' => $d->full_name,
                    'rating' => $d->rating,
                    'vehicle_type' => $d->vehicle_type,
                ],
                'vehicle_type' => $d->vehicle_type,
                'fare_quote' => null,
                'fare_note' => 'Fare confirmed by the driver on accept',
            ]);

        return response()->json(['data' => $drivers]);
    }

    /**
     * Admin console: every ride platform-wide (myRides only shows your own).
     */
    public function adminIndex(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', 'in:all,'.implode(',', Ride::STATUSES)],
            'search' => ['nullable', 'string', 'max:120'],
            'page'   => ['nullable', 'integer', 'min:1'],
        ]);

        $query = \Modules\Rides\Entities\Ride::query()
            ->leftJoin('users as u', 'u.id', '=', 'rides.user_id')
            ->select([
                'rides.*',
                'u.name as rider_name', 'u.email as rider_email',
            ])
            ->orderByDesc('rides.created_at');

        if (is_string($validated['search'] ?? null) && $validated['search'] !== '') {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('rides.pickup_address', 'ilike', "%{$search}%")
                    ->orWhere('rides.dropoff_address', 'ilike', "%{$search}%")
                    ->orWhere('u.name', 'ilike', "%{$search}%");
            });
        }

        $status = $validated['status'] ?? 'all';
        if ($status !== '' && $status !== 'all') {
            $query->where('rides.status', $status);
        }

        $total = (clone $query)->count();
        $page = (int) ($validated['page'] ?? 1);
        $rows = $query->offset(($page - 1) * 25)->limit(25)->get();

        return response()->json([
            'data'  => $rows,
            'total' => $total,
            'meta'  => ['page' => $page, 'per_page' => 25, 'total' => $total],
        ]);
    }
}
