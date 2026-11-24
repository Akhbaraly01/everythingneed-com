<?php

namespace Modules\Merchant\Services;

use Modules\Merchant\Entities\MerchantItemMatch;
use Modules\Merchant\Entities\MerchantProcurementRequest;
use Modules\Products\Entities\Product;

class MerchantProcurementService
{
    public function store(string $userId, array $items, array $meta = []): array
    {
        if (empty($items)) {
            return ['ok' => false, 'error' => 'At least one item is required'];
        }

        $request = MerchantProcurementRequest::create([
            'reference' => 'PRQ-' . strtoupper(\Illuminate\Support\Str::uuid()->toString()),
            'user_id' => $userId,
            'status' => 'submitted',
            'required_by' => $meta['required_by'] ?? null,
            'delivery_address' => $meta['delivery_address'] ?? null,
            'budget' => $meta['budget'] ?? null,
            'notes' => $meta['notes'] ?? null,
        ]);

        $matches = [];
        foreach ($items as $item) {
            $product = Product::find($item['product_id']);
            $matchStatus = 'not_available';
            $suggested = null;
            $score = null;
            if ($product && $product->is_active && ! is_null($product->approved_at)) {
                $matchStatus = (int) $product->stock_quantity >= (int) ($item['quantity'] ?? 1) ? 'available' : 'partially_available';
                $score = $matchStatus === 'available' ? 100.0 : 50.0;
            } elseif ($product) {
                $suggested = $product->getKey();
                $matchStatus = 'alternative';
                $score = 40.0;
            }
            $matches[] = MerchantItemMatch::create([
                'procurement_request_id' => $request->getKey(),
                'product_id' => $product ? $product->getKey() : null,
                'suggested_product_id' => $suggested,
                'match_status' => $matchStatus,
                'match_score' => $score,
                'supplier_id' => null,
                'quoted_price' => $product ? (float) $product->price : null,
                'notes' => $item['notes'] ?? null,
            ]);
        }

        $request->update(['status' => 'matched']);

        return ['ok' => true, 'request' => $request->fresh(['matches.product', 'matches.suggestedProduct']), 'matches' => $matches];
    }

    public function matches(string $requestId): array
    {
        $request = MerchantProcurementRequest::find($requestId);
        if (! $request) {
            return ['ok' => false, 'error' => 'Procurement request not found'];
        }
        return ['ok' => true, 'request' => $request->fresh(['matches.product', 'matches.suggestedProduct']), 'matches' => $request->matches];
    }
}
