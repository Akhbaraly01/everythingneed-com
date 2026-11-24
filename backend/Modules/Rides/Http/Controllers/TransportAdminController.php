<?php

namespace Modules\Rides\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Rides\Entities\Driver;
use Modules\Rides\Entities\Ride;
use Modules\Rides\Entities\Vehicle;

/**
 * The transport admin console.
 *
 * Beyond listing bookings (RideController::adminIndex) this moderates the
 * fleet: a driver and a vehicle only start serving work once an
 * administrator approves them, and an administrator can take either out of
 * service. The counters are read from the real rows, never accumulated in
 * a side table that could drift.
 */
class TransportAdminController extends Controller
{
    /**
     * The drivers and their fleet.
     */
    public function drivers(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', 'in:all,pending,approved,rejected'],
            'search' => ['nullable', 'string', 'max:120'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Driver::query()
            ->leftJoin('users as u', 'u.id', '=', 'drivers.user_id')
            ->select([
                'drivers.*',
                'u.name as user_name', 'u.email as user_email',
            ])
            ->orderByDesc('drivers.created_at');

        $status = $validated['status'] ?? 'all';
        if ($status !== '' && $status !== 'all') {
            $query->where('drivers.verification_status', $status);
        }

        if (is_string($validated['search'] ?? null) && $validated['search'] !== '') {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('drivers.full_name', 'ilike', "%{$search}%")
                    ->orWhere('drivers.license_number', 'ilike', "%{$search}%")
                    ->orWhere('u.email', 'ilike', "%{$search}%");
            });
        }

        $total = (clone $query)->count();
        $page = (int) ($validated['page'] ?? 1);
        $rows = $query->offset(($page - 1) * 25)->limit(25)->get();

        $vehicles = Vehicle::whereIn('driver_id', $rows->pluck('id'))->get()->groupBy('driver_id');

        return response()->json([
            'data' => $rows->map(fn ($driver) => [
                'id' => $driver->id,
                'full_name' => $driver->full_name,
                'phone' => $driver->phone,
                'license_number' => $driver->license_number,
                'vehicle_type' => $driver->vehicle_type,
                'is_available' => $driver->is_available,
                'verification_status' => $driver->verification_status,
                'verified_at' => $driver->verified_at?->toIso8601String(),
                'service_types' => $driver->service_types ?? [],
                'total_rides' => (int) $driver->total_rides,
                'total_earnings' => (float) $driver->total_earnings,
                'rating' => $driver->rating,
                'user_name' => $driver->user_name,
                'user_email' => $driver->user_email,
                'vehicles' => ($vehicles->get($driver->id) ?? collect())->map(fn (Vehicle $vehicle) => [
                    'id' => $vehicle->id,
                    'license_plate' => $vehicle->license_plate,
                    'make' => $vehicle->make,
                    'model' => $vehicle->model,
                    'vehicle_type' => $vehicle->vehicle_type,
                    'is_active' => $vehicle->is_active,
                    'verification_status' => $vehicle->verification_status,
                    'capacity_passengers' => $vehicle->capacity_passengers,
                    'capacity_kg' => $vehicle->capacity_kg,
                ])->all(),
            ])->all(),
            'total' => $total,
            'meta' => ['page' => $page, 'per_page' => 25, 'total' => $total],
        ]);
    }

    /**
     * Approve, reject or suspend a driver.
     *
     * Only an approved driver may serve a booking, so this decision is
     * what turns a self-registered driver into a working provider.
     */
    public function updateDriverVerification(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'verification_status' => ['required', 'string', 'in:'.implode(',', Driver::VERIFICATIONS)],
            'note' => ['nullable', 'string', 'max:1000'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $driver = Driver::find($id);

        if (! $driver) {
            return response()->json(['message' => 'Driver not found'], 404);
        }

        $driver->update([
            'verification_status' => $validated['verification_status'],
            'verified_at' => $validated['verification_status'] === Driver::VERIFICATION_APPROVED ? now() : null,
            'verified_by' => $request->user()->id,
            'is_available' => $validated['is_available'] ?? $driver->is_available,
        ]);

        return response()->json([
            'message' => 'Driver updated',
            'data' => [
                'id' => $driver->id,
                'verification_status' => $driver->verification_status,
                'is_available' => $driver->is_available,
                'verified_at' => $driver->verified_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Approve or suspend a vehicle.
     */
    public function updateVehicle(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'verification_status' => ['required', 'string', 'in:'.implode(',', Driver::VERIFICATIONS)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $vehicle = Vehicle::find($id);

        if (! $vehicle) {
            return response()->json(['message' => 'Vehicle not found'], 404);
        }

        $vehicle->update([
            'verification_status' => $validated['verification_status'],
            'is_active' => $validated['is_active'] ?? $vehicle->is_active,
        ]);

        return response()->json([
            'message' => 'Vehicle updated',
            'data' => [
                'id' => $vehicle->id,
                'verification_status' => $vehicle->verification_status,
                'is_active' => $vehicle->is_active,
            ],
        ]);
    }

    /**
     * The transport console's counters.
     *
     * Every number is a live count of the real rows.
     */
    public function stats(Request $request): JsonResponse
    {
        $byStatus = DB::table('rides')
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $byVertical = DB::table('rides')
            ->whereNotNull('service_type')
            ->select('service_type', DB::raw('count(*) as total'))
            ->groupBy('service_type')
            ->pluck('total', 'service_type')
            ->all();

        $revenue = (float) DB::table('rides')
            ->where('status', Ride::STATUS_COMPLETED)
            ->sum('fare');

        $outstanding = (int) DB::table('rides')
            ->where('status', Ride::STATUS_COMPLETED)
            ->where('payment_status', Ride::PAYMENT_UNPAID)
            ->count();

        return response()->json(['data' => [
            'bookings_total' => (int) array_sum($byStatus),
            'bookings_by_status' => $byStatus,
            'bookings_by_vertical' => $byVertical,
            'drivers_total' => Driver::count(),
            'drivers_by_verification' => Driver::query()
                ->select('verification_status', DB::raw('count(*) as total'))
                ->groupBy('verification_status')
                ->pluck('total', 'verification_status')
                ->all(),
            'vehicles_total' => Vehicle::count(),
            'vehicles_active' => Vehicle::where('is_active', true)->count(),
            'completed_revenue' => round($revenue, 2),
            'completed_unpaid' => $outstanding,
            'quotes_open' => (int) DB::table('transport_quotes')->where('status', 'pending')->count(),
        ]]);
    }
}
