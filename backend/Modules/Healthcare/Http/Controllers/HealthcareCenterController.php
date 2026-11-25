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

        $validated = $request->validate([
            'city' => 'nullable|string|max:120',
            'q' => 'nullable|string|max:120',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        if (! empty($validated['city'])) {
            $query->whereRaw('LOWER(city) LIKE ?', ['%' . mb_strtolower($validated['city']) . '%']);
        }
        if (! empty($validated['q'])) {
            $term = '%' . mb_strtolower($validated['q']) . '%';
            $query->where(function ($inner) use ($term) {
                $inner->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(address) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(city) LIKE ?', [$term]);
            });
        }

        $centers = $query->paginate((int) ($validated['per_page'] ?? 15));

        return response()->json([
            'data' => collect($centers->items())->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'address' => $c->address,
                'city' => $c->city,
                'phone' => $c->phone,
                'description' => $c->description,
                'is_active' => $c->is_active,
                'doctor_count' => $c->doctors()
                    ->where('is_available', true)
                    ->where('consultation_fee', '>', 0)
                    ->count(),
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
            'profession' => 'nullable|string|max:100',
            'consultation_type' => 'nullable|in:in_person,virtual,home_visit,virtual_at_center,self_service',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $query = Doctor::where('center_id', $center->id)
            ->where('is_available', true);

        if (! empty($validated['specialization'])) {
            $query->where('specialization', 'ilike', "%{$validated['specialization']}%");
        }
        if (! empty($validated['profession'])) {
            $query->where('profession', $validated['profession']);
        }

        $type = $validated['consultation_type'] ?? null;
        if ($type === 'in_person') {
            $query->where('consultation_fee', '>', 0);
        } elseif ($type === 'virtual_at_center') {
            $query->where(function ($fee) {
                $fee->where('virtual_center_fee', '>', 0)
                    ->orWhere('virtual_fee', '>', 0);
            });
        } elseif (in_array($type, ['virtual', 'self_service'], true)) {
            $query->where('virtual_fee', '>', 0);
        } elseif ($type === 'home_visit') {
            $query->where('home_visit_fee', '>', 0);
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
            'data' => collect($doctors->items())->map(fn ($d) => [
                'id' => $d->id,
                'name' => $d->full_name,
                'specialty' => $d->specialization,
                'profession' => $d->profession,
                'qualification' => $d->qualification,
                'experience_years' => $d->experience_years,
                'consultation_fee' => $d->consultation_fee,
                'virtual_fee' => $d->virtual_fee,
                'virtual_center_fee' => $d->virtual_center_fee,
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
