<?php

namespace Modules\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use Core\Support\Currencies;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Vehicles\Entities\VehicleSparePart;

class VehicleSparePartController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'in:' . implode(',', VehicleSparePart::CATEGORIES)],
            'condition' => ['nullable', 'string', 'in:' . implode(',', VehicleSparePart::CONDITIONS)],
            'brand' => ['nullable', 'string', 'max:80'],
            'make' => ['nullable', 'string', 'max:80'],
            'vehicle_type' => ['nullable', 'string', 'max:60'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'sort' => ['nullable', 'string', 'in:price_asc,price_desc,newest,name_asc,name_desc'],
        ]);

        $query = VehicleSparePart::approved()->with('vendor');

        if ($validated['search'] ?? null) {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'ilike', "%{$search}%")
                    ->orWhere('part_number', 'ilike', "%{$search}%")
                    ->orWhere('brand', 'ilike', "%{$search}%")
                    ->orWhere('description', 'ilike', "%{$search}%");
            });
        }

        if ($validated['category'] ?? null) {
            $query->where('category', $validated['category']);
        }
        if ($validated['condition'] ?? null) {
            $query->where('condition', $validated['condition']);
        }
        if ($validated['brand'] ?? null) {
            $query->where('brand', 'ilike', "%{$validated['brand']}%");
        }
        if ($validated['make'] ?? null) {
            $query->whereJsonContains('compatible_makes', $validated['make']);
        }
        if ($validated['vehicle_type'] ?? null) {
            $query->whereJsonContains('compatible_vehicle_types', $validated['vehicle_type']);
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
            'name_asc' => $query->orderBy('title', 'asc'),
            'name_desc' => $query->orderBy('title', 'desc'),
            default => $query->orderByDesc('created_at'),
        };

        $parts = $query->paginate((int) ($validated['per_page'] ?? 15));

        return response()->json([
            'data' => $parts->items(),
            'meta' => [
                'current_page' => $parts->currentPage(),
                'last_page' => $parts->lastPage(),
                'per_page' => $parts->perPage(),
                'total' => $parts->total(),
            ],
            'filters' => [
                'categories' => VehicleSparePart::CATEGORIES,
                'category_labels' => VehicleSparePart::CATEGORY_LABELS,
                'conditions' => VehicleSparePart::CONDITIONS,
                'currency' => Currencies::default(),
            ],
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $part = VehicleSparePart::with('vendor')
            ->where('id', $id)
            ->whereNotNull('approved_at')
            ->where('is_active', true)
            ->first();

        if (!$part) {
            return response()->json(['message' => 'Spare part not found'], 404);
        }

        return response()->json(['data' => $part]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'part_number' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'string', 'in:' . implode(',', VehicleSparePart::CATEGORIES)],
            'condition' => ['nullable', 'string', 'in:' . implode(',', VehicleSparePart::CONDITIONS)],
            'compatible_makes' => ['nullable', 'array'],
            'compatible_models' => ['nullable', 'array'],
            'compatible_years' => ['nullable', 'string', 'max:100'],
            'compatible_vehicle_types' => ['nullable', 'array'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'description' => ['nullable', 'string', 'max:3000'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'images' => ['nullable', 'array'],
            'specifications' => ['nullable', 'array'],
            'brand' => ['nullable', 'string', 'max:80'],
        ]);

        $part = VehicleSparePart::create(array_merge($validated, [
            'vendor_id' => $request->user()->vendor?->id ?? $request->user()->id,
            'slug' => Str::slug($validated['title']) . '-' . Str::random(6),
            'condition' => $validated['condition'] ?? VehicleSparePart::CONDITION_NEW,
            'stock_quantity' => $validated['stock_quantity'] ?? 0,
            'currency' => $validated['currency'] ?? Currencies::default(),
            'is_active' => true,
        ]));

        return response()->json(['message' => 'Spare part listed successfully', 'data' => $part], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $part = VehicleSparePart::where('id', $id)->first();

        if (!$part) {
            return response()->json(['message' => 'Spare part not found'], 404);
        }

        if ($part->vendor_id !== ($request->user()->vendor?->id ?? $request->user()->id)) {
            return response()->json(['message' => 'You do not own this spare part'], 403);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:200'],
            'part_number' => ['sometimes', 'nullable', 'string', 'max:80'],
            'category' => ['sometimes', 'nullable', 'string', 'in:' . implode(',', VehicleSparePart::CATEGORIES)],
            'condition' => ['sometimes', 'string', 'in:' . implode(',', VehicleSparePart::CONDITIONS)],
            'compatible_makes' => ['sometimes', 'nullable', 'array'],
            'compatible_models' => ['sometimes', 'nullable', 'array'],
            'compatible_years' => ['sometimes', 'nullable', 'string', 'max:100'],
            'compatible_vehicle_types' => ['sometimes', 'nullable', 'array'],
            'stock_quantity' => ['sometimes', 'integer', 'min:0'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'description' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'image_url' => ['sometimes', 'nullable', 'string', 'max:500'],
            'images' => ['sometimes', 'array'],
            'specifications' => ['sometimes', 'array'],
            'brand' => ['sometimes', 'nullable', 'string', 'max:80'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['title'])) {
            $validated['slug'] = Str::slug($validated['title']) . '-' . Str::random(6);
        }

        $part->update($validated);

        return response()->json(['message' => 'Spare part updated', 'data' => $part->fresh()]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $part = VehicleSparePart::where('id', $id)->first();

        if (!$part) {
            return response()->json(['message' => 'Spare part not found'], 404);
        }

        if ($part->vendor_id !== ($request->user()->vendor?->id ?? $request->user()->id)) {
            return response()->json(['message' => 'You do not own this spare part'], 403);
        }

        $part->delete();

        return response()->json(['message' => 'Spare part removed']);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'in:pending,approved,rejected'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = VehicleSparePart::with('vendor');

        if ($validated['search'] ?? null) {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'ilike', "%{$search}%")
                    ->orWhere('part_number', 'ilike', "%{$search}%")
                    ->orWhere('brand', 'ilike', "%{$search}%");
            });
        }

        if ($validated['status'] ?? null) {
            match ($validated['status']) {
                'pending' => $query->whereNull('approved_at')->where('is_active', true),
                'approved' => $query->whereNotNull('approved_at')->where('is_active', true),
                'rejected' => $query->where('is_active', false),
            };
        }

        $parts = $query->orderByDesc('created_at')->paginate((int) ($validated['per_page'] ?? 25));

        return response()->json([
            'data' => $parts->items(),
            'meta' => [
                'current_page' => $parts->currentPage(),
                'last_page' => $parts->lastPage(),
                'per_page' => $parts->perPage(),
                'total' => $parts->total(),
            ],
        ]);
    }

    public function approve(string $id): JsonResponse
    {
        $part = VehicleSparePart::where('id', $id)->first();

        if (!$part) {
            return response()->json(['message' => 'Spare part not found'], 404);
        }

        $part->update(['approved_at' => now()]);

        return response()->json(['message' => 'Spare part approved', 'data' => $part->fresh()]);
    }

    public function reject(string $id): JsonResponse
    {
        $part = VehicleSparePart::where('id', $id)->first();

        if (!$part) {
            return response()->json(['message' => 'Spare part not found'], 404);
        }

        $part->update(['is_active' => false, 'approved_at' => null]);

        return response()->json(['message' => 'Spare part rejected', 'data' => $part->fresh()]);
    }
}
