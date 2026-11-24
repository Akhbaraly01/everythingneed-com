<?php

namespace Modules\Merchant\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Merchant\Services\MerchantProfileService;

class MerchantProfileController extends Controller
{
    public function __construct(private MerchantProfileService $profiles) {}

    public function show(Request $request): JsonResponse
    {
        $profile = \Modules\Merchant\Entities\MerchantProfile::where('user_id', $request->user()->getKey())->first();
        if (! $profile) {
            return response()->json(['message' => 'No merchant profile'], 404);
        }
        return response()->json(['message' => 'Merchant profile', 'data' => $profile]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'business_type' => ['sometimes', 'string', 'in:wholesaler,retailer,reseller,distributor,institution,supplier,manufacturer'],
            'pricing_group' => ['nullable', 'string', 'max:100'],
            'tax_id' => ['nullable', 'string', 'max:100'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url'],
            'address' => ['nullable', 'array'],
        ]);

        $result = $this->profiles->store($request->user()->getKey(), $data);
        if (! $result['ok']) {
            return response()->json(['message' => $result['error']], 422);
        }
        return response()->json(['message' => 'Merchant profile created', 'data' => $result['profile']], 201);
    }
}
