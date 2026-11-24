<?php

namespace Modules\Merchant\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Merchant\Services\MerchantProcurementService;

class MerchantProcurementController extends Controller
{
    public function __construct(private MerchantProcurementService $procurement) {}

    public function index(Request $request): JsonResponse
    {
        $requests = \Modules\Merchant\Entities\MerchantProcurementRequest::where('user_id', $request->user()->getKey())
            ->with(['matches.product', 'matches.suggestedProduct'])
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'message' => 'Procurement requests',
            'data' => $requests,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'string', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.notes' => ['nullable', 'string'],
            'required_by' => ['nullable', 'date'],
            'delivery_address' => ['nullable', 'array'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $result = $this->procurement->store($request->user()->getKey(), $data['items'], [
            'required_by' => $data['required_by'] ?? null,
            'delivery_address' => $data['delivery_address'] ?? null,
            'budget' => $data['budget'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
        if (! $result['ok']) {
            return response()->json(['message' => $result['error']], 422);
        }

        return response()->json(['message' => 'Procurement request submitted', 'data' => $result['request'], 'matches' => $result['matches']], 201);
    }

    public function show(Request $request, string $requestId): JsonResponse
    {
        $req = \Modules\Merchant\Entities\MerchantProcurementRequest::where('user_id', $request->user()->getKey())
            ->with(['matches.product', 'matches.suggestedProduct'])
            ->find($requestId);
        if (! $req) {
            return response()->json(['message' => 'Procurement request not found'], 404);
        }
        return response()->json(['message' => 'Procurement request detail', 'data' => $req, 'matches' => $req->matches]);
    }

    public function matches(Request $request, string $requestId): JsonResponse
    {
        $result = $this->procurement->matches($requestId);
        if (! $result['ok']) {
            return response()->json(['message' => $result['error']], 404);
        }
        return response()->json(['message' => 'Item matches', 'data' => $result]);
    }
}
