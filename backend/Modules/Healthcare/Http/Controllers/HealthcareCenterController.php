<?php

namespace Modules\Healthcare\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Healthcare\Entities\Doctor;
use Modules\Healthcare\Entities\HealthcareCenter;

/**
 * Public healthcare-center surface.
 *
 * Centers let patients browse facilities, see the doctors practicing at each
 * one, and book against a doctor's real published availability. This is the
 * backend behind the "Physical at center" consultation mode.
 */
class HealthcareCenterController extends Controller
{
    /**
     * List active healthcare centers (public).
     */
    public function index(Request $request): JsonResponse
    {
        $query = HealthcareCenter::where('is_active', true)
            ->orderBy('city')
            ->orderBy('name');

        if ($city = $request->get('city')) {
            $query->where('city', 'ilike', "%{$city}%");
        }

        $centers = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'data' => $centers->items()->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'address' => $c->address,
                'city' => $c->city,
                'phone' => $c->phone,
                'description' => $c->description,
                'is_active' => $c->is_active,
                'doctor_count' => $c->doctors()->where('is_available', true)->count(),
            ]),
            'meta' => [
                'current_page' => $centers->currentPage(),
                'last_page' => $centers->lastPage(),
                'per_page' => $centers->perPage(),
                'total' => $centers->total(),
            ],
        ]);
    }

    /**
     * Doctors practicing at a center, with their real published availability
     * summary (next bookable slot) so patients can pick a doctor at a center.
     */
    public function doctors(Request $request, string $centerId): JsonResponse
    {
        $center = HealthcareCenter::where('is_active', true)->find($centerId);

        if (!$center) {
            return response()->json(['message' => 'Healthcare center not found'], 404);
        }

        $validated = $request->validate([
            'specialization' => 'nullable|string|max:100',
            'consultation_type' => 'nullable|in:in_person,virtual,home_visit',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $query = Doctor::where('center_id', $center->id)
            ->where('is_available', true);

        if ($validated['specialization']) {
            $query->where('specialization', 'ilike', "%{$validated['specialization']}%");
        }

        $doctors = $query->orderBy('full_name')
            ->paginate((int) ($validated['per_page'] ?? 15));

        return response()->json([
            'center' => [
                'id' => $center->id,
                'name' => $center->name,
                'city' => $center->city,
                'address' => $center->address,
                'phone' => $center->phone,
            ],
            'data' => $doctors->items()->map(fn ($d) => [
                'id' => $d->id,
                'name' => $d->full_name,
                'specialty' => $d->specialization,
                'profession' => $d->profession,
                'qualification' => $d->qualification,
                'experience_years' => $d->experience_years,
                'consultation_fee' => $d->consultation_fee,
                'virtual_fee' => $d->virtual_fee,
                'home_visit_fee' => $d->home_visit_fee,
                'avatar_url' => $d->avatar_url,
                'is_available' => $d->is_available,
                'rating' => $d->rating,
            ]),
            'meta' => [
                'current_page' => $doctors->currentPage(),
                'last_page' => $doctors->lastPage(),
                'per_page' => $doctors->perPage(),
                'total' => $doctors->total(),
            ],
        ]);
    }
}
