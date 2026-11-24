<?php

namespace Modules\Merchant\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Merchant\Services\MerchantOrderService;

class MerchantOrderController extends Controller
{
    public function __construct(private MerchantOrderService $orders) {}

    public function index(Request $request): JsonResponse
    {
        $orders = \Modules\Merchant\Entities\MerchantOrder::where('user_id', $request->user()->getKey())
            ->with(['items.product', 'delivery'])
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'message' => 'Merchant orders',
            'data' => $orders,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'delivery_address' => ['required', 'array'],
            'delivery_address.country' => ['required', 'string'],
            'delivery_address.city' => ['required', 'string'],
            'delivery_address.address_line_1' => ['required', 'string'],
            'payment_reference' => ['nullable', 'string'],
        ]);

        $result = $this->orders->place($request->user()->getKey(), $data['delivery_address'], $data['payment_reference'] ?? null);
        if (! $result['ok']) {
            return response()->json(['message' => $result['error']], 422);
        }

        return response()->json([
            'message' => 'Order placed',
            'data' => $result['order'],
        ], 201);
    }

    public function show(Request $request, string $order): JsonResponse
    {
        $order = \Modules\Merchant\Entities\MerchantOrder::where('user_id', $request->user()->getKey())
            ->with(['items.product', 'delivery'])
            ->find($order);
        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }
        return response()->json(['message' => 'Order detail', 'data' => $order]);
    }
}
