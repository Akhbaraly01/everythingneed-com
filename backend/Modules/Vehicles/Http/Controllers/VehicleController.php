<?php

namespace Modules\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use Core\Support\Currencies;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Vehicles\Entities\Vehicle;
use Modules\Vehicles\Entities\VehicleType;

class VehicleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'make' => ['nullable', 'string', 'max:80'],
            'model' => ['nullable', 'string', 'max:80'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:' . ((int) date('Y') + 1)],
            'condition' => ['nullable', 'string', 'in:' . implode(',', Vehicle::CONDITIONS)],
            'vehicle_type' => ['nullable', 'string', 'max:60'],
            'body_type' => ['nullable', 'string', 'max:60'],
            'color' => ['nullable', 'string', 'max:60'],
            'fuel_type' => ['nullable', 'string', 'max:40'],
            'transmission' => ['nullable', 'string', 'max:40'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'location' => ['nullable', 'string', 'max:200'],
            'is_negotiable' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'sort' => ['nullable', 'string', 'in:price_asc,price_desc,year_asc,year_desc,name_asc,name_desc,newest'],
        ]);

        $query = Vehicle::approved()->with('vendor');

        if ($validated['search'] ?? null) {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'ilike', "%{$search}%")
                    ->orWhere('make', 'ilike', "%{$search}%")
                    ->orWhere('model', 'ilike', "%{$search}%")
                    ->orWhere('description', 'ilike', "%{$search}%")
                    ->orWhere('color', 'ilike', "%{$search}%");
            });
        }

        if ($validated['make'] ?? null) {
            $query->where('make', 'ilike', "%{$validated['make']}%");
        }
        if ($validated['model'] ?? null) {
            $query->where('model', 'ilike', "%{$validated['model']}%");
        }
        if ($validated['year'] ?? null) {
            $query->where('year', $validated['year']);
        }
        if ($validated['condition'] ?? null) {
            $query->where('condition', $validated['condition']);
        }
        if ($validated['vehicle_type'] ?? null) {
            $query->where('vehicle_type', $validated['vehicle_type']);
        }
        if ($validated['body_type'] ?? null) {
            $query->where('body_type', $validated['body_type']);
        }
        if ($validated['color'] ?? null) {
            $query->where('color', 'ilike', "%{$validated['color']}%");
        }
        if ($validated['fuel_type'] ?? null) {
            $query->where('fuel_type', $validated['fuel_type']);
        }
        if ($validated['transmission'] ?? null) {
            $query->where('transmission', $validated['transmission']);
        }
        if ($validated['location'] ?? null) {
            $query->where('location', 'ilike', "%{$validated['location']}%");
        }
        if (isset($validated['is_negotiable'])) {
            $query->where('is_negotiable', $validated['is_negotiable']);
        }
        if (($validated['min_price'] ?? null) !== null) {
            $query->where('price', '>=', $validated['min_price']);
        }
        if (($validated['max_price'] ?? null) !== null) {
            $query->where('price', '<=', $validated['max_price']);
        }

        $sort = $validated['sort'] ?? 'newest';
        match ($sort) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'year_asc' => $query->orderBy('year', 'asc'),
            'year_desc' => $query->orderBy('year', 'desc'),
            'name_asc' => $query->orderBy('make', 'asc')->orderBy('model', 'asc'),
            'name_desc' => $query->orderBy('make', 'desc')->orderBy('model', 'desc'),
            default => $query->orderByDesc('created_at'),
        };

        $vehicles = $query->paginate((int) ($validated['per_page'] ?? 15));

        return response()->json([
            'data' => $vehicles->items(),
            'meta' => [
                'current_page' => $vehicles->currentPage(),
                'last_page' => $vehicles->lastPage(),
                'per_page' => $vehicles->perPage(),
                'total' => $vehicles->total(),
            ],
            'filters' => [
                'conditions' => Vehicle::CONDITIONS,
                'vehicle_types' => Vehicle::VEHICLE_TYPES,
                'vehicle_type_labels' => Vehicle::VEHICLE_TYPE_LABELS,
                'body_types' => Vehicle::BODY_TYPES,
                'currency' => Currencies::default(),
            ],
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $vehicle = Vehicle::with(['vendor', 'enquiries', 'vehicleType'])
            ->where('id', $id)
            ->whereNotNull('approved_at')
            ->where('is_active', true)
            ->first();

        if (!$vehicle) {
            return response()->json(['message' => 'Vehicle not found'], 404);
        }

        return response()->json(['data' => $vehicle]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'make' => ['required', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:80'],
            'year' => ['required', 'integer', 'min:1900', 'max:' . ((int) date('Y') + 1)],
            'condition' => ['required', 'string', 'in:' . implode(',', Vehicle::CONDITIONS)],
            'vehicle_type' => ['nullable', 'string', 'max:60'],
            'body_type' => ['nullable', 'string', 'max:60'],
            'color' => ['nullable', 'string', 'max:60'],
            'trim' => ['nullable', 'string', 'max:80'],
            'mileage_km' => ['nullable', 'integer', 'min:0'],
            'fuel_type' => ['nullable', 'string', 'max:40'],
            'transmission' => ['nullable', 'string', 'max:40'],
            'engine_cc' => ['nullable', 'string', 'max:20'],
            'seating_capacity' => ['nullable', 'integer', 'min:1'],
            'load_capacity_kg' => ['nullable', 'numeric', 'min:0'],
            'registration_status' => ['nullable', 'string', 'max:40'],
            'vin' => ['nullable', 'string', 'max:50'],
            'location' => ['required', 'string', 'max:200'],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'is_negotiable' => ['nullable', 'boolean'],
            'warranty_info' => ['nullable', 'string', 'max:200'],
            'service_history' => ['nullable', 'string'],
            'description' => ['nullable', 'string', 'max:3000'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'images' => ['nullable', 'array'],
            'video_url' => ['nullable', 'string', 'max:500'],
            'specifications' => ['nullable', 'array'],
            'vehicle_type_id' => ['nullable', 'uuid', 'exists:vehicle_types,id'],
        ]);

        $vehicle = Vehicle::create(array_merge($validated, [
            'vendor_id' => $request->user()->vendor?->id ?? $request->user()->id,
            'slug' => Str::slug($validated['title']) . '-' . Str::random(6),
            'currency' => $validated['currency'] ?? Currencies::default(),
            'is_negotiable' => $validated['is_negotiable'] ?? false,
            'is_active' => true,
            'is_sold' => false,
        ]));

        return response()->json(['message' => 'Vehicle listed successfully', 'data' => $vehicle], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $vehicle = Vehicle::where('id', $id)->first();

        if (!$vehicle) {
            return response()->json(['message' => 'Vehicle not found'], 404);
        }

        if ($vehicle->vendor_id !== ($request->user()->vendor?->id ?? $request->user()->id)) {
            return response()->json(['message' => 'You do not own this vehicle'], 403);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:200'],
            'make' => ['sometimes', 'string', 'max:80'],
            'model' => ['sometimes', 'string', 'max:80'],
            'year' => ['sometimes', 'integer', 'min:1900', 'max:' . ((int) date('Y') + 1)],
            'condition' => ['sometimes', 'string', 'in:' . implode(',', Vehicle::CONDITIONS)],
            'vehicle_type' => ['sometimes', 'nullable', 'string', 'max:60'],
            'body_type' => ['sometimes', 'nullable', 'string', 'max:60'],
            'color' => ['sometimes', 'nullable', 'string', 'max:60'],
            'trim' => ['sometimes', 'nullable', 'string', 'max:80'],
            'mileage_km' => ['sometimes', 'integer', 'min:0'],
            'fuel_type' => ['sometimes', 'nullable', 'string', 'max:40'],
            'transmission' => ['sometimes', 'nullable', 'string', 'max:40'],
            'seating_capacity' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'load_capacity_kg' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'is_negotiable' => ['sometimes', 'boolean'],
            'warranty_info' => ['sometimes', 'nullable', 'string', 'max:200'],
            'service_history' => ['sometimes', 'nullable', 'string'],
            'description' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'image_url' => ['sometimes', 'nullable', 'string', 'max:500'],
            'images' => ['sometimes', 'array'],
            'video_url' => ['sometimes', 'nullable', 'string', 'max:500'],
            'specifications' => ['sometimes', 'array'],
            'is_active' => ['sometimes', 'boolean'],
            'is_sold' => ['sometimes', 'boolean'],
            'vehicle_type_id' => ['sometimes', 'nullable', 'uuid', 'exists:vehicle_types,id'],
        ]);

        if (isset($validated['title'])) {
            $validated['slug'] = Str::slug($validated['title']) . '-' . Str::random(6);
        }

        $vehicle->update($validated);

        return response()->json(['message' => 'Vehicle updated', 'data' => $vehicle->fresh()]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $vehicle = Vehicle::where('id', $id)->first();

        if (!$vehicle) {
            return response()->json(['message' => 'Vehicle not found'], 404);
        }

        if ($vehicle->vendor_id !== ($request->user()->vendor?->id ?? $request->user()->id)) {
            return response()->json(['message' => 'You do not own this vehicle'], 403);
        }

        $vehicle->delete();

        return response()->json(['message' => 'Vehicle removed']);
    }

    public function approve(Request $request, string $id): JsonResponse
    {
        $vehicle = Vehicle::where('id', $id)->first();

        if (!$vehicle) {
            return response()->json(['message' => 'Vehicle not found'], 404);
        }

        $vehicle->update(['approved_at' => now()]);

        return response()->json(['message' => 'Vehicle approved', 'data' => $vehicle->fresh()]);
    }

    public function reject(Request $request, string $id): JsonResponse
    {
        $vehicle = Vehicle::where('id', $id)->first();

        if (!$vehicle) {
            return response()->json(['message' => 'Vehicle not found'], 404);
        }

        $vehicle->update([
            'is_active' => false,
            'approved_at' => null,
        ]);

        return response()->json(['message' => 'Vehicle rejected', 'data' => $vehicle->fresh()]);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'in:pending,approved,rejected,sold'],
            'vehicle_type' => ['nullable', 'string', 'max:60'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Vehicle::with('vendor');

        if ($validated['search'] ?? null) {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'ilike', "%{$search}%")
                    ->orWhere('make', 'ilike', "%{$search}%")
                    ->orWhere('model', 'ilike', "%{$search}%");
            });
        }

        if ($validated['vehicle_type'] ?? null) {
            $query->where('vehicle_type', $validated['vehicle_type']);
        }

        if ($validated['status'] ?? null) {
            match ($validated['status']) {
                'pending' => $query->whereNull('approved_at')->where('is_active', true),
                'approved' => $query->whereNotNull('approved_at')->where('is_active', true)->where('is_sold', false),
                'rejected' => $query->where(function ($q) {
                    $q->whereNull('approved_at')->orWhere('is_active', false);
                }),
                'sold' => $query->where('is_sold', true),
            };
        }

        $vehicles = $query->orderByDesc('created_at')->paginate((int) ($validated['per_page'] ?? 25));

        return response()->json([
            'data' => $vehicles->items(),
            'meta' => [
                'current_page' => $vehicles->currentPage(),
                'last_page' => $vehicles->lastPage(),
                'per_page' => $vehicles->perPage(),
                'total' => $vehicles->total(),
            ],
        ]);
    }

    // Vehicle types taxonomy endpoints
    public function vehicleTypes(): JsonResponse
    {
        $types = VehicleType::active()
            ->roots()
            ->with('children')
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'data' => $types,
            'vehicle_type_codes' => Vehicle::VEHICLE_TYPES,
            'vehicle_type_labels' => Vehicle::VEHICLE_TYPE_LABELS,
        ]);
    }
}
