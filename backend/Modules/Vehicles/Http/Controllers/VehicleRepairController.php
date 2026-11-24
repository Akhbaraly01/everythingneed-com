<?php

namespace Modules\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Vehicles\Entities\VehicleRepair;

class VehicleRepairController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = VehicleRepair::query();

        $user = $request->user();
        if ($user->hasPermission('vehicles.admin.view')) {
            // no scope: moderation console
        } elseif ($user->vendor) {
            // Providers see repairs assigned to them
            $query->where(function ($q) use ($user) {
                $q->where('provider_id', $user->id)
                    ->orWhere('assigned_provider_id', $user->id);
            });
        } else {
            $query->where('customer_id', $user->id);
        }

        $validated = $request->validate([
            'status' => ['nullable', 'string', 'in:' . implode(',', VehicleRepair::STATUSES)],
            'service_type' => ['nullable', 'string', 'in:' . implode(',', VehicleRepair::SERVICE_TYPES)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        if ($validated['status'] ?? null) {
            $query->where('status', $validated['status']);
        }
        if ($validated['service_type'] ?? null) {
            $query->where('service_type', $validated['service_type']);
        }

        $repairs = $query->with(['customer', 'provider', 'assignedProvider'])
            ->orderByDesc('created_at')
            ->paginate((int) ($validated['per_page'] ?? 15));

        return response()->json([
            'data' => $repairs->items(),
            'meta' => [
                'current_page' => $repairs->currentPage(),
                'last_page' => $repairs->lastPage(),
                'per_page' => $repairs->perPage(),
                'total' => $repairs->total(),
            ],
            'service_types' => VehicleRepair::SERVICE_TYPES,
            'service_type_labels' => VehicleRepair::SERVICE_TYPE_LABELS,
            'location_types' => VehicleRepair::LOCATION_TYPES,
            'location_type_labels' => VehicleRepair::LOCATION_TYPE_LABELS,
            'statuses' => VehicleRepair::STATUSES,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_make' => ['required', 'string', 'max:80'],
            'vehicle_model' => ['required', 'string', 'max:80'],
            'vehicle_year' => ['required', 'integer', 'min:1900', 'max:' . ((int) date('Y') + 1)],
            'service_type' => ['required', 'string', 'in:' . implode(',', VehicleRepair::SERVICE_TYPES)],
            'issue_description' => ['required', 'string', 'max:1000'],
            'location' => ['required', 'string', 'max:200'],
            'service_location_type' => ['nullable', 'string', 'in:' . implode(',', VehicleRepair::LOCATION_TYPES)],
            'service_coverage_area' => ['nullable', 'string', 'max:200'],
            'preferred_date' => ['nullable', 'date', 'after_or_equal:today'],
            'preferred_time' => ['nullable', 'string', 'max:20'],
            'images' => ['nullable', 'array'],
        ]);

        $repair = VehicleRepair::create(array_merge($validated, [
            'customer_id' => $request->user()->id,
            'status' => VehicleRepair::STATUS_REQUESTED,
            'currency' => 'USD',
            'service_location_type' => $validated['service_location_type'] ?? VehicleRepair::LOC_WORKSHOP,
            'images' => $validated['images'] ?? null,
        ]));

        return response()->json(['message' => 'Repair request submitted', 'data' => $repair], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $repair = VehicleRepair::with(['customer', 'provider', 'assignedProvider'])
            ->where('id', $id)->first();

        if (!$repair) {
            return response()->json(['message' => 'Repair not found'], 404);
        }

        $user = $request->user();
        if ($repair->customer_id !== $user->id
            && $repair->provider_id !== $user->id
            && $repair->assigned_provider_id !== $user->id
            && !$user->hasPermissionTo('vehicles.repairs.manage')
        ) {
            return response()->json(['message' => 'Not authorized'], 403);
        }

        return response()->json(['data' => $repair]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $repair = VehicleRepair::where('id', $id)->first();

        if (!$repair) {
            return response()->json(['message' => 'Repair not found'], 404);
        }

        $user = $request->user();

        // Provider/admin update path
        if (($user->vendor && ($repair->provider_id === $user->id || $repair->assigned_provider_id === $user->id))
            || $user->hasPermissionTo('vehicles.repairs.manage')
        ) {
            $validated = $request->validate([
                'provider_id' => ['sometimes', 'uuid', 'exists:users,id'],
                'assigned_provider_id' => ['sometimes', 'uuid', 'exists:users,id'],
                'status' => ['sometimes', 'string', 'in:' . implode(',', VehicleRepair::STATUSES)],
                'quoted_price' => ['sometimes', 'numeric', 'min:0'],
                'currency' => ['sometimes', 'string', 'size:3'],
                'work_authorization_notes' => ['sometimes', 'string', 'max:2000'],
                'provider_notes' => ['sometimes', 'string', 'max:2000'],
                'estimated_duration_hours' => ['sometimes', 'numeric', 'min:0'],
            ]);

            if (isset($validated['assigned_provider_id'])) {
                $repair->assigned_provider_id = $validated['assigned_provider_id'];
                $repair->provider_assigned_at = now();
                if ($repair->status === VehicleRepair::STATUS_QUOTE_ACCEPTED
                    || $repair->status === VehicleRepair::STATUS_QUOTED) {
                    $repair->status = VehicleRepair::STATUS_ASSIGNED;
                }
            }
            if (isset($validated['provider_id'])) {
                $repair->provider_id = $validated['provider_id'];
            }
            if (isset($validated['status'])) {
                $repair->status = $validated['status'];
                if ($validated['status'] === VehicleRepair::STATUS_COMPLETED) {
                    $repair->completed_at = now();
                }
            }
            if (isset($validated['quoted_price'])) {
                $repair->quoted_price = $validated['quoted_price'];
                if ($repair->status === VehicleRepair::STATUS_REQUESTED) {
                    $repair->status = VehicleRepair::STATUS_QUOTED;
                }
            }
            if (isset($validated['currency'])) {
                $repair->currency = $validated['currency'];
            }
            if (isset($validated['work_authorization_notes'])) {
                $repair->work_authorization_notes = $validated['work_authorization_notes'];
            }
            if (isset($validated['provider_notes'])) {
                $repair->provider_notes = $validated['provider_notes'];
            }
            if (isset($validated['estimated_duration_hours'])) {
                $repair->estimated_duration_hours = $validated['estimated_duration_hours'];
            }

            $repair->save();

            return response()->json(['message' => 'Repair updated', 'data' => $repair->fresh()]);
        }

        // Customer update path
        if ($repair->customer_id === $user->id) {
            $validated = $request->validate([
                'status' => ['sometimes', 'string', 'in:cancelled,quote_accepted'],
            ]);

            if (isset($validated['status'])) {
                if ($validated['status'] === 'cancelled') {
                    $repair->status = VehicleRepair::STATUS_CANCELLED;
                } elseif ($validated['status'] === 'quote_accepted'
                    && $repair->status === VehicleRepair::STATUS_QUOTED) {
                    $repair->status = VehicleRepair::STATUS_QUOTE_ACCEPTED;
                    $repair->quote_accepted_at = now();
                }
            }
            $repair->save();

            return response()->json(['message' => 'Repair updated', 'data' => $repair->fresh()]);
        }

        return response()->json(['message' => 'Not authorized'], 403);
    }

    // Provider submits a quote for a repair
    public function submitQuote(Request $request, string $id): JsonResponse
    {
        $repair = VehicleRepair::where('id', $id)->first();

        if (!$repair) {
            return response()->json(['message' => 'Repair not found'], 404);
        }

        $user = $request->user();
        if (!$user->vendor && !$user->hasPermissionTo('vehicles.repairs.manage')) {
            return response()->json(['message' => 'Only service providers can submit quotes'], 403);
        }

        $validated = $request->validate([
            'quoted_price' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'estimated_duration_hours' => ['nullable', 'numeric', 'min:0'],
            'work_authorization_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $repair->update([
            'quoted_price' => $validated['quoted_price'],
            'currency' => $validated['currency'] ?? $repair->currency ?? 'USD',
            'estimated_duration_hours' => $validated['estimated_duration_hours'] ?? null,
            'work_authorization_notes' => $validated['work_authorization_notes'] ?? null,
            'provider_id' => $repair->provider_id ?? $user->id,
            'status' => VehicleRepair::STATUS_QUOTED,
        ]);

        return response()->json(['message' => 'Quote submitted', 'data' => $repair->fresh()]);
    }

    // Customer accepts a quote
    public function acceptQuote(Request $request, string $id): JsonResponse
    {
        $repair = VehicleRepair::where('id', $id)->first();

        if (!$repair) {
            return response()->json(['message' => 'Repair not found'], 404);
        }

        if ($repair->customer_id !== $request->user()->id) {
            return response()->json(['message' => 'Not authorized'], 403);
        }

        if ($repair->status !== VehicleRepair::STATUS_QUOTED) {
            return response()->json(['message' => 'Repair is not in quoted status'], 422);
        }

        $repair->update([
            'status' => VehicleRepair::STATUS_QUOTE_ACCEPTED,
            'quote_accepted_at' => now(),
        ]);

        return response()->json(['message' => 'Quote accepted', 'data' => $repair->fresh()]);
    }

    // Admin assigns a provider
    public function assignProvider(Request $request, string $id): JsonResponse
    {
        $repair = VehicleRepair::where('id', $id)->first();

        if (!$repair) {
            return response()->json(['message' => 'Repair not found'], 404);
        }

        $validated = $request->validate([
            'assigned_provider_id' => ['required', 'uuid', 'exists:users,id'],
        ]);

        $repair->update([
            'assigned_provider_id' => $validated['assigned_provider_id'],
            'provider_assigned_at' => now(),
            'status' => VehicleRepair::STATUS_ASSIGNED,
        ]);

        return response()->json(['message' => 'Provider assigned', 'data' => $repair->fresh()]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $repair = VehicleRepair::where('id', $id)
            ->where('customer_id', $request->user()->id)->first();

        if (!$repair) {
            return response()->json(['message' => 'Repair not found'], 404);
        }

        $repair->delete();

        return response()->json(['message' => 'Repair request removed']);
    }
}
