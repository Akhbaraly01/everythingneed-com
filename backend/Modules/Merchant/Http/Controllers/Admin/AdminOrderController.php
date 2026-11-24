<?php

namespace Modules\Merchant\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminOrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orders = \Modules\Merchant\Entities\MerchantOrder::with('user', 'items.product', 'delivery')
            ->orderByDesc('created_at')
            ->paginate(25);

        return response()->json([
            'message' => 'Merchant orders',
            'data' => $orders->items(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function update(Request $request, string $order): JsonResponse
    {
        $order = \Modules\Merchant\Entities\MerchantOrder::find($order);
        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }
        $data = $request->validate([
            'status' => ['sometimes', 'string', 'in:pending,confirmed,assigned,dispatched,delivered,failed,cancelled,refunded'],
            'payment_status' => ['sometimes', 'string', 'in:unpaid,paid,failed,refunded'],
            'notes' => ['sometimes', 'string'],
        ]);
        $order->update($data);
        return response()->json(['message' => 'Order updated', 'data' => $order->fresh()]);
    }
}
