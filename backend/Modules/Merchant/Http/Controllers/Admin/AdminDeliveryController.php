<?php

namespace Modules\Merchant\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Merchant\Services\MerchantDeliveryService;

class AdminDeliveryController extends Controller
{
    public function __construct(private MerchantDeliveryService $deliveries) {}

    public function index(Request $request): JsonResponse
    {
        $deliveries = \Modules\Merchant\Entities\MerchantDelivery::with('order.user', 'order.items.product')
            ->orderByDesc('created_at')
            ->paginate(25);

        return response()->json([
            'message' => 'Deliveries',
            'data' => $deliveries->items(),
            'meta' => [
                'current_page' => $deliveries->currentPage(),
                'last_page' => $deliveries->lastPage(),
                'per_page' => $deliveries->perPage(),
                'total' => $deliveries->total(),
            ],
        ]);
    }

    public function assign(Request $request, string $delivery): JsonResponse
    {
        $data = $request->validate([
            'carrier' => ['required', 'string', 'max:100'],
        ]);
        $result = $this->deliveries->assign($delivery, $data['carrier'], $request->user()->getKey());
        if (! $result['ok']) {
            return response()->json(['message' => $result['error']], 422);
        }
        return response()->json(['message' => 'Delivery assigned', 'data' => $result['delivery']]);
    }

    public function deliver(Request $request, string $delivery): JsonResponse
    {
        $data = $request->validate([
            'tracking_number' => ['required', 'string', 'max:100'],
            'proof_of_delivery_url' => ['nullable', 'url'],
        ]);
        $result = $this->deliveries->deliver($delivery, $data['tracking_number'], $data['proof_of_delivery_url'] ?? null, $request->user()->getKey());
        if (! $result['ok']) {
            return response()->json(['message' => $result['error']], 422);
        }
        return response()->json(['message' => 'Delivery completed', 'data' => $result['delivery']]);
    }

    public function fail(Request $request, string $delivery): JsonResponse
    {
        $data = $request->validate([
            'failure_reason' => ['required', 'string'],
        ]);
        $result = $this->deliveries->fail($delivery, $data['failure_reason'], $request->user()->getKey());
        if (! $result['ok']) {
            return response()->json(['message' => $result['error']], 422);
        }
        return response()->json(['message' => 'Delivery marked failed', 'data' => $result['delivery']]);
    }
}
