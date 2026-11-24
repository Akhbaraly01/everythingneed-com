<?php

namespace Modules\Merchant\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Merchant\Services\MerchantQuoteService;

class MerchantQuoteController extends Controller
{
    public function __construct(private MerchantQuoteService $quotes) {}

    public function index(Request $request): JsonResponse
    {
        $quotes = \Modules\Merchant\Entities\MerchantQuote::where('user_id', $request->user()->getKey())
            ->with('items.product')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'message' => 'Supplier quotations',
            'data' => $quotes,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'string', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string'],
        ]);

        $result = $this->quotes->store($request->user()->getKey(), $data['items'], $data['notes'] ?? null);
        if (! $result['ok']) {
            return response()->json(['message' => $result['error']], 422);
        }

        return response()->json(['message' => 'Quotation request created', 'data' => $result['quote']], 201);
    }

    public function show(Request $request, string $quote): JsonResponse
    {
        $quote = \Modules\Merchant\Entities\MerchantQuote::where('user_id', $request->user()->getKey())
            ->with('items.product')
            ->find($quote);
        if (! $quote) {
            return response()->json(['message' => 'Quotation not found'], 404);
        }
        return response()->json(['message' => 'Quotation detail', 'data' => $quote]);
    }

    public function respond(Request $request, string $quote): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'string'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $supplierId = $request->user()->getKey();
        $result = $this->quotes->respond($quote, $supplierId, $data['items'], $data['notes'] ?? null);
        if (! $result['ok']) {
            return response()->json(['message' => $result['error']], 422);
        }
        return response()->json(['message' => 'Quotation responded', 'data' => $result['quote']]);
    }

    public function accept(Request $request, string $quote): JsonResponse
    {
        $result = $this->quotes->accept($quote, $request->user()->getKey());
        if (! $result['ok']) {
            return response()->json(['message' => $result['error']], 422);
        }
        return response()->json(['message' => 'Quotation accepted', 'data' => $result['quote']]);
    }

    public function reject(Request $request, string $quote): JsonResponse
    {
        $result = $this->quotes->reject($quote, $request->user()->getKey());
        if (! $result['ok']) {
            return response()->json(['message' => $result['error']], 422);
        }
        return response()->json(['message' => 'Quotation rejected', 'data' => $result['quote']]);
    }
}
