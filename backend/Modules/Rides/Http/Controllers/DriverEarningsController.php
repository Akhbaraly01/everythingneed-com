<?php

namespace Modules\Rides\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Rides\Entities\Driver;
use Modules\Rides\Entities\Ride;
use Modules\Rides\Entities\TransportQuote;

/**
 * Driver earnings and work history.
 *
 * Two kinds of work live in the same table, so both are reported here:
 * the on-demand passenger rides (`/api/drivers/rides`) and the transport
 * vertical bookings (moving, delivery, hire, freight). The earnings view
 * adds them together, because a driver who does both is paid by both.
 *
 * Analytics only - riders are not yet charged through the platform (the
 * payment flow is P4), so no wallet credit is issued here; this is the
 * view the payout flow will build on.
 */
class DriverEarningsController extends Controller
{
    private function driverOrFail(Request $request): Driver
    {
        $driver = Driver::where('user_id', $request->user()->id)->first();

        if (! $driver) {
            abort(response()->json(['message' => 'Driver profile required'], 403));
        }

        return $driver;
    }

    /** Completed rides driven by this driver, fare on record. */
    private function completedFor(Driver $driver)
    {
        return Ride::where('driver_id', $driver->id)
            ->where('status', 'completed')
            ->whereNotNull('fare');
    }

    /**
     * Completed transport bookings driven by this driver.
     */
    private function completedTransportFor(Driver $driver)
    {
        return Ride::where('driver_id', $driver->id)
            ->where('status', 'completed')
            ->whereNotNull('service_type')
            ->whereNotNull('fare');
    }

    public function earnings(Request $request): JsonResponse
    {
        $driver = $this->driverOrFail($request);
        $base = $this->completedFor($driver);

        $sumSince = fn (string $since): float => (float) (clone $base)
            ->where('completed_at', '>=', $since)
            ->sum('fare');

        $total = (float) (clone $base)->sum('fare');
        $count = (int) (clone $base)->count();

        $recent = (clone $base)
            ->orderByDesc('completed_at')
            ->limit(10)
            ->get(['id', 'dropoff_address', 'fare', 'currency', 'distance_km', 'duration_minutes', 'completed_at']);

        $transport = $this->completedTransportFor($driver);
        $transportTotal = (float) (clone $transport)->sum('fare');
        $transportCount = (int) (clone $transport)->count();

        $transportByVertical = (clone $transport)
            ->select('service_type', DB::raw('count(*) as total'), DB::raw('sum(fare) as earned'))
            ->groupBy('service_type')
            ->get()
            ->map(fn ($row) => [
                'service_type' => $row->service_type,
                'count' => (int) $row->total,
                'earned' => round((float) $row->earned, 2),
            ])->all();

        return response()->json([
            'data' => [
                'total_earned' => round($total + $transportTotal, 2),
                'today' => round($sumSince(now()->startOfDay()->toDateTimeString()), 2),
                'week' => round($sumSince(now()->subDays(7)->toDateTimeString()), 2),
                'month' => round($sumSince(now()->subDays(30)->toDateTimeString()), 2),
                'ride_count' => $count,
                'transport_count' => $transportCount,
                'average_fare' => $count > 0 ? round($total / $count, 2) : 0.0,
                'currency' => (string) ($recent->first()->currency ?? 'USD'),
                'driver' => [
                    'full_name' => $driver->full_name,
                    'total_rides' => (int) $driver->total_rides,
                    'rating' => $driver->rating,
                    'vehicle_type' => $driver->vehicle_type,
                    'verification_status' => $driver->verification_status,
                ],
                'recent' => $recent,
                'transport' => [
                    'total_earned' => round($transportTotal, 2),
                    'by_vertical' => $transportByVertical,
                ],
            ],
        ]);
    }

    /**
     * Driver-scoped ride history (the rider list endpoint only shows
     * rides you requested).
     */
    public function rides(Request $request): JsonResponse
    {
        $driver = $this->driverOrFail($request);

        $validated = $request->validate([
            'status' => ['nullable', 'string', 'in:all,'.implode(',', Ride::STATUSES)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Ride::where('driver_id', $driver->id);

        $status = $validated['status'] ?? 'all';
        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $rides = $query->orderByDesc('created_at')
            ->paginate((int) ($validated['per_page'] ?? 15));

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
     * Open-request feed (RIDE-002): unassigned, immediately-actionable ride
     * requests that any online driver can browse and accept.
     *
     * Only rides with status `requested`, no bound driver, and no future
     * scheduled time are shown — a scheduled ride is not yet actionable on
     * demand. Returns 403 to non-drivers and to drivers who are offline.
     */
    public function openRequests(Request $request): JsonResponse
    {
        $driver = $this->driverOrFail($request);

        if (! $driver->is_available) {
            return response()->json([
                'message' => 'Go online to see open ride requests.',
            ], 403);
        }

        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $rides = Ride::where('status', Ride::STATUS_REQUESTED)
            ->whereNull('driver_id')
            ->whereNull('scheduled_for')
            ->with('user')
            ->orderByDesc('created_at')
            ->paginate((int) ($validated['per_page'] ?? 15));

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
     * The transport vertical's open feed: bookings that are waiting for a
     * provider quote.
     *
     * A booking shows up here when it has no driver, has not been
     * cancelled and has not already been accepted.
     */
    public function openTransportRequests(Request $request): JsonResponse
    {
        $driver = $this->driverOrFail($request);

        if (! $driver->is_available) {
            return response()->json([
                'message' => 'Go online to see open transport requests.',
            ], 403);
        }

        // Only a verified provider sees the open feed: the bookings are
        // real work, and an unverified account may not take them.
        if (! $driver->isApproved()) {
            return response()->json([
                'message' => 'Your provider account is awaiting verification.',
            ], 403);
        }

        $validated = $request->validate([
            'service_type' => ['nullable', 'string', 'max:50'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Ride::whereNotNull('service_type')
            ->whereIn('status', [Ride::STATUS_REQUESTED, Ride::STATUS_QUOTED])
            ->whereNull('driver_id')
            ->where('user_id', '!=', $driver->user_id);

        if (! empty($validated['service_type'])) {
            $query->where('service_type', $validated['service_type']);
        }

        $bookings = $query->with('user')->orderByDesc('created_at')
            ->paginate((int) ($validated['per_page'] ?? 15));

        return response()->json([
            'data' => $bookings->items(),
            'meta' => [
                'current_page' => $bookings->currentPage(),
                'last_page' => $bookings->lastPage(),
                'per_page' => $bookings->perPage(),
                'total' => $bookings->total(),
            ],
        ]);
    }

    /**
     * The transport bookings this driver is working on or has quoted.
     */
    public function transportBookings(Request $request): JsonResponse
    {
        $driver = $this->driverOrFail($request);

        $validated = $request->validate([
            'status' => ['nullable', 'string', 'in:all,'.implode(',', Ride::STATUSES)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Ride::whereNotNull('service_type')->where(function ($q) use ($driver) {
            $q->where('driver_id', $driver->id)
                ->orWhereIn('id', TransportQuote::where('driver_id', $driver->id)->pluck('ride_id'));
        });

        $status = $validated['status'] ?? 'all';
        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $bookings = $query->orderByDesc('created_at')
            ->paginate((int) ($validated['per_page'] ?? 15));

        return response()->json([
            'data' => $bookings->items(),
            'meta' => [
                'current_page' => $bookings->currentPage(),
                'last_page' => $bookings->lastPage(),
                'per_page' => $bookings->perPage(),
                'total' => $bookings->total(),
            ],
        ]);
    }
}
