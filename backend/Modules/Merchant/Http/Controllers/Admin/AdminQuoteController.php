<?php

namespace Modules\Merchant\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminQuoteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $quotes = \Modules\Merchant\Entities\MerchantQuote::with('user', 'items.product')
            ->orderByDesc('created_at')
            ->paginate(25);

        return response()->json([
            'message' => 'Supplier quotations',
            'data' => $quotes->items(),
            'meta' => [
                'current_page' => $quotes->currentPage(),
                'last_page' => $quotes->lastPage(),
                'per_page' => $quotes->perPage(),
                'total' => $quotes->total(),
            ],
        ]);
    }

    public function update(Request $request, string $quote): JsonResponse
    {
        $quote = \Modules\Merchant\Entities\MerchantQuote::find($quote);
        if (! $quote) {
            return response()->json(['message' => 'Quotation not found'], 404);
        }
        $data = $request->validate([
            'status' => ['sometimes', 'string', 'in:open,quoted,accepted,rejected,expired,converted'],
            'notes' => ['sometimes', 'string'],
        ]);
        $quote->update($data);
        return response()->json(['message' => 'Quotation updated', 'data' => $quote->fresh()]);
    }
}
