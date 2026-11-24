<?php

namespace Modules\Merchant\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSupplierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $suppliers = \Modules\Merchant\Entities\MerchantProfile::whereIn('business_type', ['supplier', 'manufacturer', 'distributor'])
            ->with('user')
            ->orderByDesc('created_at')
            ->paginate(25);

        return response()->json([
            'message' => 'Suppliers',
            'data' => $suppliers->items(),
            'meta' => [
                'current_page' => $suppliers->currentPage(),
                'last_page' => $suppliers->lastPage(),
                'per_page' => $suppliers->perPage(),
                'total' => $suppliers->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'string', 'exists:users,id', 'unique:merchant_profiles,user_id'],
            'business_name' => ['required', 'string', 'max:255'],
            'business_type' => ['required', 'string', 'in:supplier,manufacturer,distributor'],
            'contact_email' => ['nullable', 'email'],
        ]);

        $supplier = \Modules\Merchant\Entities\MerchantProfile::create(array_merge($data, [
            'verification_status' => 'pending',
        ]));

        return response()->json(['message' => 'Supplier created', 'data' => $supplier], 201);
    }

    public function update(Request $request, string $supplier): JsonResponse
    {
        $supplier = \Modules\Merchant\Entities\MerchantProfile::find($supplier);
        if (! $supplier) {
            return response()->json(['message' => 'Supplier not found'], 404);
        }
        $data = $request->validate([
            'business_name' => ['sometimes', 'string', 'max:255'],
            'business_type' => ['sometimes', 'string', 'in:supplier,manufacturer,distributor'],
            'verification_status' => ['sometimes', 'string', 'in:pending,verified,suspended,rejected'],
            'contact_email' => ['sometimes', 'email'],
        ]);
        $supplier->update($data);
        return response()->json(['message' => 'Supplier updated', 'data' => $supplier->fresh()]);
    }

    public function destroy(Request $request, string $supplier): JsonResponse
    {
        $supplier = \Modules\Merchant\Entities\MerchantProfile::find($supplier);
        if (! $supplier) {
            return response()->json(['message' => 'Supplier not found'], 404);
        }
        $supplier->delete();
        return response()->json(['message' => 'Supplier deleted']);
    }
}
