<?php

namespace Modules\Merchant\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Core\Services\Contracts\AuditServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Merchant\Services\MerchantProfileService;

class AdminMerchantController extends Controller
{
    public function __construct(
        private MerchantProfileService $profiles,
        private AuditServiceInterface $audit,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $profiles = \Modules\Merchant\Entities\MerchantProfile::with('user')
            ->orderByDesc('created_at')
            ->paginate(25);

        return response()->json([
            'message' => 'Merchant profiles',
            'data' => $profiles->items(),
            'meta' => [
                'current_page' => $profiles->currentPage(),
                'last_page' => $profiles->lastPage(),
                'per_page' => $profiles->perPage(),
                'total' => $profiles->total(),
            ],
        ]);
    }

    public function show(Request $request, string $profile): JsonResponse
    {
        $profile = \Modules\Merchant\Entities\MerchantProfile::with('user')->find($profile);
        if (! $profile) {
            return response()->json(['message' => 'Merchant profile not found'], 404);
        }
        return response()->json(['message' => 'Merchant profile detail', 'data' => $profile]);
    }

    public function update(Request $request, string $profile): JsonResponse
    {
        $data = $request->validate([
            'business_name' => ['sometimes', 'string', 'max:255'],
            'business_type' => ['sometimes', 'string', 'in:wholesaler,retailer,reseller,distributor,institution,supplier,manufacturer'],
            'pricing_group' => ['nullable', 'string', 'max:100'],
            'tax_id' => ['nullable', 'string', 'max:100'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url'],
            'address' => ['nullable', 'array'],
            'verification_status' => ['sometimes', 'string', 'in:pending,verified,suspended,rejected'],
        ]);

        $merchant = \Modules\Merchant\Entities\MerchantProfile::find($profile);
        if (! $merchant) {
            return response()->json(['message' => 'Merchant profile not found'], 404);
        }
        $merchant->update($data);
        $this->audit->log([
            'action' => 'merchant.profile.admin_updated',
            'entity_type' => 'merchant_profile',
            'entity_id' => $merchant->getKey(),
            'performed_by' => $request->user()->getKey(),
            'new_values' => $data,
        ]);

        return response()->json(['message' => 'Merchant profile updated', 'data' => $merchant->fresh()]);
    }

    public function verify(Request $request, string $profile): JsonResponse
    {
        $merchant = \Modules\Merchant\Entities\MerchantProfile::find($profile);
        if (! $merchant) {
            return response()->json(['message' => 'Merchant profile not found'], 404);
        }
        $result = $this->profiles->verify($merchant->user_id, $request->user()->getKey());
        if (! $result['ok']) {
            return response()->json(['message' => $result['error']], 422);
        }
        return response()->json(['message' => 'Merchant verified', 'data' => $result['profile']]);
    }

    public function suspend(Request $request, string $profile): JsonResponse
    {
        $merchant = \Modules\Merchant\Entities\MerchantProfile::find($profile);
        if (! $merchant) {
            return response()->json(['message' => 'Merchant profile not found'], 404);
        }
        $result = $this->profiles->suspend($merchant->user_id, $request->user()->getKey());
        if (! $result['ok']) {
            return response()->json(['message' => $result['error']], 422);
        }
        return response()->json(['message' => 'Merchant suspended', 'data' => $result['profile']]);
    }
}
