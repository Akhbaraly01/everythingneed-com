<?php

namespace Modules\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Vehicles\Entities\VehicleEnquiry;

class VehicleEnquiryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = VehicleEnquiry::with('vehicle');

        // Customers see their own enquiries; vendors see enquiries on their
        // vehicles; admins (vehicles.admin.view) moderate everything.
        $user = $request->user();
        if ($user->hasPermission('vehicles.admin.view')) {
            // no scope: moderation console
        } elseif ($user->vendor) {
            $query->whereHas('vehicle', fn ($q) => $q->where('vendor_id', $user->vendor->id));
        } else {
            $query->where('customer_id', $user->id);
        }

        $perPage = min(50, max(1, (int) $request->integer('per_page', 15)));
        $enquiries = $query->orderByDesc('created_at')->paginate($perPage);

        return response()->json([
            'data' => $enquiries->items(),
            'meta' => [
                'current_page' => $enquiries->currentPage(),
                'last_page' => $enquiries->lastPage(),
                'per_page' => $enquiries->perPage(),
                'total' => $enquiries->total(),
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
            'message' => ['nullable', 'string', 'max:1000'],
            'enquiry_type' => ['nullable', 'string', 'in:'.implode(',', VehicleEnquiry::ENQUIRY_TYPES)],
        ]);

        $enquiry = VehicleEnquiry::create(array_merge($validated, [
            'customer_id' => $request->user()->id,
            'status' => VehicleEnquiry::STATUS_NEW,
        ]));

        return response()->json(['message' => 'Enquiry submitted', 'data' => $enquiry], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $enquiry = VehicleEnquiry::where('id', $id)->first();

        if (! $enquiry) {
            return response()->json(['message' => 'Enquiry not found'], 404);
        }

        // Only vendors/admins can respond to enquiries
        $user = $request->user();
        if ($user->vendor) {
            $vehicle = \Modules\Vehicles\Entities\Vehicle::where('id', $enquiry->vehicle_listing_id)
                ->where('vendor_id', $user->vendor->id)
                ->first();
            if (! $vehicle) {
                return response()->json(['message' => 'You do not own this vehicle'], 403);
            }
        } elseif (! in_array($user->role, ['super_admin', 'administrator', 'moderator'])) {
            return response()->json(['message' => 'Not authorized'], 403);
        }

        $validated = $request->validate([
            'status' => ['sometimes', 'string', 'in:'.implode(',', VehicleEnquiry::STATUSES)],
            'admin_response' => ['sometimes', 'string', 'max:2000'],
        ]);

        if (isset($validated['status'])) {
            $enquiry->status = $validated['status'];
        }
        if (isset($validated['admin_response'])) {
            $enquiry->admin_response = $validated['admin_response'];
            $enquiry->responded_at = now();
        }

        $enquiry->save();

        return response()->json(['message' => 'Enquiry updated', 'data' => $enquiry->fresh()]);
    }

    public function destroy(string $id): JsonResponse
    {
        $enquiry = VehicleEnquiry::where('id', $id)->where('customer_id', request()->user()->id)->first();

        if (! $enquiry) {
            return response()->json(['message' => 'Enquiry not found'], 404);
        }

        $enquiry->delete();

        return response()->json(['message' => 'Enquiry removed']);
    }
}
