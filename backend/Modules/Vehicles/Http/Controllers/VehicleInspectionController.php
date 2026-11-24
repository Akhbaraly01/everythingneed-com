<?php

namespace Modules\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Vehicles\Entities\VehicleInspection;

class VehicleInspectionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = VehicleInspection::with('vehicle');

        $user = $request->user();
        if ($user->hasPermission('vehicles.admin.view')) {
            // no scope: moderation console
        } elseif ($user->vendor) {
            $query->whereHas('vehicle', fn ($q) => $q->where('vendor_id', $user->vendor->id));
        } else {
            $query->where('customer_id', $user->id);
        }

        $perPage = min(50, max(1, (int) $request->integer('per_page', 15)));
        $inspections = $query->orderByDesc('created_at')->paginate($perPage);

        return response()->json([
            'data' => $inspections->items(),
            'meta' => [
                'current_page' => $inspections->currentPage(),
                'last_page' => $inspections->lastPage(),
                'per_page' => $inspections->perPage(),
                'total' => $inspections->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_listing_id' => ['required', 'uuid', 'exists:vehicle_listings,id'],
            'name' => ['required', 'string', 'max:200'],
            'email' => ['required', 'email', 'max:200'],
            'phone' => ['nullable', 'string', 'max:50'],
            'preferred_date' => ['required', 'date', 'after_or_equal:today'],
            'preferred_time' => ['nullable', 'string', 'max:20'],
            'location' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $inspection = VehicleInspection::create(array_merge($validated, [
            'customer_id' => $request->user()->id,
            'status' => VehicleInspection::STATUS_REQUESTED,
        ]));

        return response()->json(['message' => 'Inspection requested', 'data' => $inspection], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $inspection = VehicleInspection::where('id', $id)->first();

        if (! $inspection) {
            return response()->json(['message' => 'Inspection not found'], 404);
        }

        $user = $request->user();
        if ($user->vendor) {
            $vehicle = \Modules\Vehicles\Entities\Vehicle::where('id', $inspection->vehicle_listing_id)
                ->where('vendor_id', $user->vendor->id)
                ->first();
            if (! $vehicle) {
                return response()->json(['message' => 'You do not own this vehicle'], 403);
            }
        } elseif (! in_array($user->role, ['super_admin', 'administrator', 'moderator'])) {
            return response()->json(['message' => 'Not authorized'], 403);
        }

        $validated = $request->validate([
            'status' => ['sometimes', 'string', 'in:'.implode(',', VehicleInspection::STATUSES)],
            'notes' => ['sometimes', 'string', 'max:1000'],
            'inspection_report' => ['sometimes', 'string'],
        ]);

        if (isset($validated['status'])) {
            $inspection->status = $validated['status'];
            if ($validated['status'] === VehicleInspection::STATUS_COMPLETED) {
                $inspection->completed_at = now();
            }
        }
        if (isset($validated['notes'])) {
            $inspection->notes = $validated['notes'];
        }
        if (isset($validated['inspection_report'])) {
            $inspection->inspection_report = $validated['inspection_report'];
        }

        $inspection->save();

        return response()->json(['message' => 'Inspection updated', 'data' => $inspection->fresh()]);
    }

    public function destroy(string $id): JsonResponse
    {
        $inspection = VehicleInspection::where('id', $id)->where('customer_id', request()->user()->id)->first();

        if (! $inspection) {
            return response()->json(['message' => 'Inspection not found'], 404);
        }

        $inspection->delete();

        return response()->json(['message' => 'Inspection removed']);
    }
}
