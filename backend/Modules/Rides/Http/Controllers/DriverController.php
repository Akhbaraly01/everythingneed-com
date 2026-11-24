<?php

namespace Modules\Rides\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Rides\Entities\Driver;
use Modules\Rides\Entities\Vehicle;

/**
 * Driver and vehicle self-service.
 *
 * A driver keeps one profile, may own one or more vehicles and may serve
 * one or more transport verticals. Everything a driver writes about
 * themselves is public data; anything that decides whether they may work
 * (the verification state) is owned by an administrator.
 */
class DriverController extends Controller
{
    /** Register the current user as a driver (one profile per user). */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:150',
            'phone' => 'required|string|max:30',
            'license_number' => 'required|string|max:50',
            'vehicle_type' => 'required|string|max:50',
            'bio' => 'nullable|string|max:2000',
            'home_city' => 'nullable|string|max:120',
            'service_types' => 'nullable|array|max:10',
            'service_types.*' => 'string|max:50',
        ]);

        if (Driver::where('user_id', $request->user()->id)->exists()) {
            return response()->json(['message' => 'You are already registered as a driver'], 409);
        }

        $driver = Driver::create(array_merge($validated, [
            'user_id' => $request->user()->id,
            'is_available' => true,
            'verification_status' => Driver::VERIFICATION_PENDING,
        ]));

        return response()->json([
            'message' => 'Driver registered successfully',
            'data' => $this->present($driver),
        ], 201);
    }

    /**
     * Update the driver's own profile.
     *
     * The verification state, the earnings totals and the rating are not
     * writable here - they belong to the server and the administrators.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $driver = Driver::where('user_id', $request->user()->id)->first();

        if (! $driver) {
            return response()->json(['message' => 'Not a registered driver'], 403);
        }

        $validated = $request->validate([
            'full_name' => 'sometimes|string|max:150',
            'phone' => 'sometimes|string|max:30',
            'license_number' => 'sometimes|string|max:50',
            'vehicle_type' => 'sometimes|string|max:50',
            'bio' => 'nullable|string|max:2000',
            'home_city' => 'nullable|string|max:120',
            'service_types' => 'nullable|array|max:10',
            'service_types.*' => 'string|max:50',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $driver->update($validated);

        return response()->json([
            'message' => 'Profile updated',
            'data' => $this->present($driver->fresh()),
        ]);
    }

    /** Toggle the current driver's availability for new requests. */
    public function setAvailability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'is_available' => 'required|boolean',
        ]);

        $driver = Driver::where('user_id', $request->user()->id)->first();

        if (! $driver) {
            return response()->json(['message' => 'Not a registered driver'], 403);
        }

        $driver->update(['is_available' => $validated['is_available']]);

        return response()->json([
            'message' => 'Availability updated',
            'data' => $this->present($driver->fresh()),
        ]);
    }

    /** The current user's driver profile, if any. */
    public function me(Request $request): JsonResponse
    {
        $driver = Driver::where('user_id', $request->user()->id)->first();

        if (! $driver) {
            return response()->json(['message' => 'Not a registered driver'], 404);
        }

        return response()->json(['data' => $this->present($driver->load('vehicles'))]);
    }

    /**
     * The current driver's vehicles.
     */
    public function vehicles(Request $request): JsonResponse
    {
        $driver = Driver::where('user_id', $request->user()->id)->first();

        if (! $driver) {
            return response()->json(['message' => 'Not a registered driver'], 403);
        }

        $vehicles = $driver->vehicles()->orderBy('license_plate')->get()
            ->map(fn (Vehicle $vehicle) => $this->presentVehicle($vehicle));

        return response()->json(['data' => $vehicles]);
    }

    /**
     * Add a vehicle to the driver's fleet.
     */
    public function storeVehicle(Request $request): JsonResponse
    {
        $driver = Driver::where('user_id', $request->user()->id)->first();

        if (! $driver) {
            return response()->json(['message' => 'Not a registered driver'], 403);
        }

        $validated = $request->validate([
            'make' => 'required|string|max:80',
            'model' => 'required|string|max:80',
            'year' => 'required|integer|min:1950|max:'.((int) date('Y') + 2),
            'color' => 'required|string|max:40',
            'license_plate' => 'required|string|max:30',
            'vehicle_type' => 'required|string|max:50',
            'image_url' => 'nullable|string|max:500',
            'capacity_passengers' => 'nullable|integer|min:1|max:100',
            'capacity_kg' => 'nullable|numeric|min:0|max:100000',
            'features' => 'nullable|array|max:20',
            'features.*' => 'string|max:80',
        ]);

        if (Vehicle::where('license_plate', $validated['license_plate'])->exists()) {
            return response()->json(['message' => 'That licence plate is already registered'], 422);
        }

        $vehicle = Vehicle::create(array_merge($validated, [
            'id' => (string) Str::uuid(),
            'driver_id' => $driver->id,
            'verification_status' => Driver::VERIFICATION_PENDING,
        ]));

        return response()->json([
            'message' => 'Vehicle added',
            'data' => $this->presentVehicle($vehicle),
        ], 201);
    }

    /**
     * Update one of the driver's own vehicles.
     */
    public function updateVehicle(Request $request, string $id): JsonResponse
    {
        $driver = Driver::where('user_id', $request->user()->id)->first();

        if (! $driver) {
            return response()->json(['message' => 'Not a registered driver'], 403);
        }

        $vehicle = Vehicle::where('id', $id)->where('driver_id', $driver->id)->first();

        if (! $vehicle) {
            return response()->json(['message' => 'Vehicle not found'], 404);
        }

        $validated = $request->validate([
            'make' => 'sometimes|string|max:80',
            'model' => 'sometimes|string|max:80',
            'year' => 'sometimes|integer|min:1950|max:'.((int) date('Y') + 2),
            'color' => 'sometimes|string|max:40',
            'license_plate' => 'sometimes|string|max:30',
            'vehicle_type' => 'sometimes|string|max:50',
            'image_url' => 'nullable|string|max:500',
            'capacity_passengers' => 'nullable|integer|min:1|max:100',
            'capacity_kg' => 'nullable|numeric|min:0|max:100000',
            'features' => 'nullable|array|max:20',
            'features.*' => 'string|max:80',
        ]);

        if (! empty($validated['license_plate'])) {
            $clash = Vehicle::where('license_plate', $validated['license_plate'])
                ->where('id', '!=', $vehicle->id)
                ->exists();

            if ($clash) {
                return response()->json(['message' => 'That licence plate is already registered'], 422);
            }
        }

        $vehicle->update($validated);

        return response()->json([
            'message' => 'Vehicle updated',
            'data' => $this->presentVehicle($vehicle->fresh()),
        ]);
    }

    /**
     * Take one of the driver's own vehicles out of service.
     *
     * The row is kept so the bookings it already served still resolve;
     * the vehicle simply stops appearing in the fleet.
     */
    public function destroyVehicle(Request $request, string $id): JsonResponse
    {
        $driver = Driver::where('user_id', $request->user()->id)->first();

        if (! $driver) {
            return response()->json(['message' => 'Not a registered driver'], 403);
        }

        $vehicle = Vehicle::where('id', $id)->where('driver_id', $driver->id)->first();

        if (! $vehicle) {
            return response()->json(['message' => 'Vehicle not found'], 404);
        }

        $active = DB::table('rides')
            ->where('assigned_vehicle_id', $vehicle->id)
            ->whereIn('status', [
                \Modules\Rides\Entities\Ride::STATUS_REQUESTED,
                \Modules\Rides\Entities\Ride::STATUS_QUOTED,
                \Modules\Rides\Entities\Ride::STATUS_ACCEPTED,
                \Modules\Rides\Entities\Ride::STATUS_IN_PROGRESS,
            ])
            ->count();

        if ($active > 0) {
            return response()->json([
                'message' => 'This vehicle is still serving a booking and cannot be removed yet',
            ], 409);
        }

        $vehicle->update(['is_active' => false]);

        return response()->json([
            'message' => 'Vehicle taken out of service',
            'data' => $this->presentVehicle($vehicle->fresh()),
        ]);
    }

    /**
     * The shape the API returns for a driver profile.
     *
     * @return array<string, mixed>
     */
    private function present(Driver $driver): array
    {
        return [
            'id' => $driver->id,
            'full_name' => $driver->full_name,
            'phone' => $driver->phone,
            'license_number' => $driver->license_number,
            'vehicle_type' => $driver->vehicle_type,
            'is_available' => $driver->is_available,
            'rating' => $driver->rating,
            'rating_count' => $driver->rating_count,
            'total_rides' => $driver->total_rides,
            'total_earnings' => $driver->total_earnings,
            'completed_transports' => $driver->completed_transports,
            'bio' => $driver->bio,
            'home_city' => $driver->home_city,
            'service_types' => $driver->service_types ?? [],
            'verification_status' => $driver->verification_status,
            'verified_at' => $driver->verified_at?->toIso8601String(),
            'latitude' => $driver->latitude,
            'longitude' => $driver->longitude,
            'vehicles' => $driver->vehicles
                ? $driver->vehicles->map(fn (Vehicle $vehicle) => $this->presentVehicle($vehicle))->all()
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentVehicle(Vehicle $vehicle): array
    {
        return [
            'id' => $vehicle->id,
            'make' => $vehicle->make,
            'model' => $vehicle->model,
            'year' => $vehicle->year,
            'color' => $vehicle->color,
            'license_plate' => $vehicle->license_plate,
            'vehicle_type' => $vehicle->vehicle_type,
            'image_url' => $vehicle->image_url,
            'capacity_passengers' => (int) $vehicle->capacity_passengers,
            'capacity_kg' => $vehicle->capacity_kg !== null ? (float) $vehicle->capacity_kg : null,
            'is_active' => $vehicle->is_active,
            'verification_status' => $vehicle->verification_status,
            'features' => $vehicle->features ?? [],
        ];
    }
}
