<?php

namespace Modules\Merchant\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantDeliveryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->getKey();
        $deliveries = \Modules\Merchant\Entities\MerchantDelivery::whereHas('order', function ($q) use ($userId) {
            $q->where('user_id', $userId);
        })->with('order')->orderByDesc('created_at')->get();

        return response()->json([
            'message' => 'Deliveries',
            'data' => $deliveries,
        ]);
    }

    public function show(Request $request, string $delivery): JsonResponse
    {
        $userId = $request->user()->getKey();
        $delivery = \Modules\Merchant\Entities\MerchantDelivery::whereHas('order', function ($q) use ($userId) {
            $q->where('user_id', $userId);
        })->with('order')->find($delivery);
        if (! $delivery) {
            return response()->json(['message' => 'Delivery not found'], 404);
        }
        return response()->json(['message' => 'Delivery detail', 'data' => $delivery]);
    }
}
