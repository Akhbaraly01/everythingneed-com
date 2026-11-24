<?php

namespace Modules\Merchant\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Merchant\Services\MerchantCatalogService;
use Modules\Merchant\Services\MerchantPricingService;

class MerchantCatalogController extends Controller
{
    public function __construct(
        private MerchantCatalogService $catalog,
        private MerchantPricingService $pricing,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $profile = $this->catalog->profile($request->user()->getKey());
        $pricingGroup = optional($profile)->pricing_group;

        $result = $this->catalog->catalog(
            $request->only(['search', 'category', 'vendor_id', 'brand_id', 'sort']),
            max(1, (int) $request->get('page', 1)),
            max(1, min(100, (int) $request->get('per_page', 20))),
            $pricingGroup,
        );

        return response()->json([
            'message' => 'Merchant catalogue',
            'data' => $result->data,
            'meta' => $result->meta,
            'pricing_group' => $pricingGroup,
        ]);
    }

    public function show(Request $request, string $product): JsonResponse
    {
        $profile = $this->catalog->profile($request->user()->getKey());
        $item = $this->catalog->show($product, optional($profile)->pricing_group);
        if (! $item) {
            return response()->json(['message' => 'Product not found'], 404);
        }
        return response()->json(['message' => 'Product detail', 'data' => $item]);
    }
}
