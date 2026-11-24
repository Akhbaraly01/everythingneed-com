<?php

namespace Modules\Merchant\Services;

use Core\Services\Contracts\AuditServiceInterface;
use Modules\Merchant\Entities\MerchantQuote;
use Modules\Merchant\Entities\MerchantQuoteItem;
use Modules\Products\Entities\Product;

class MerchantQuoteService
{
    public function __construct(private AuditServiceInterface $audit) {}

    public function store(string $userId, array $items, ?string $notes = null): array
    {
        if (empty($items)) {
            return ['ok' => false, 'error' => 'At least one item is required'];
        }

        $subtotal = 0.0;
        $quoteItems = [];
        foreach ($items as $item) {
            $product = Product::find($item['product_id']);
            if (! $product || ! $product->is_active || is_null($product->approved_at)) {
                return ['ok' => false, 'error' => sprintf('Product %s is unavailable', $item['product_id'] ?? '?')];
            }
            $quantity = (int) ($item['quantity'] ?? 1);
            $unitPrice = (float) $product->price;
            $lineTotal = $unitPrice * $quantity;
            $subtotal += $lineTotal;
            $quoteItems[] = [
                'product_id' => $product->getKey(),
                'product_name' => $product->name,
                'quantity' => $quantity,
                'unit_price' => round($unitPrice, 2),
                'line_total' => round($lineTotal, 2),
            ];
        }

        $tax = round($subtotal * 0.0, 2);
        $total = round($subtotal + $tax, 2);

        $quote = MerchantQuote::create([
            'reference' => 'RFQ-' . strtoupper(\Illuminate\Support\Str::uuid()->toString()),
            'user_id' => $userId,
            'status' => 'open',
            'valid_until' => now()->addDays(7),
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $total,
            'currency' => 'USD',
            'notes' => $notes,
        ]);

        foreach ($quoteItems as $line) {
            MerchantQuoteItem::create([
                'quote_id' => $quote->getKey(),
                'product_id' => $line['product_id'],
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'line_total' => $line['line_total'],
            ]);
        }

        $this->audit->log([
            'action' => 'merchant.quote.created',
            'entity_type' => 'merchant_quote',
            'entity_id' => $quote->getKey(),
            'performed_by' => $userId,
            'new_values' => ['reference' => $quote->reference, 'total' => $total],
        ]);

        return ['ok' => true, 'quote' => $quote->fresh(['items.product'])];
    }

    public function respond(string $quoteId, string $supplierId, array $items, ?string $notes = null): array
    {
        $quote = MerchantQuote::find($quoteId);
        if (! $quote || $quote->status !== 'open') {
            return ['ok' => false, 'error' => 'Quote not found or not open'];
        }

        $subtotal = 0.0;
        foreach ($items as $item) {
            $quoteItem = $quote->items()->where('product_id', $item['product_id'])->first();
            if (! $quoteItem) {
                continue;
            }
            $unitPrice = (float) ($item['unit_price'] ?? $quoteItem->unit_price);
            $lineTotal = $unitPrice * (int) $quoteItem->quantity;
            $quoteItem->update(['unit_price' => round($unitPrice, 2), 'line_total' => round($lineTotal, 2)]);
            $subtotal += $lineTotal;
        }

        $quote->update([
            'status' => 'quoted',
            'subtotal' => round($subtotal, 2),
            'total' => round($subtotal + (float) $quote->tax, 2),
            'notes' => $notes ?? $quote->notes,
        ]);
        $this->audit->log([
            'action' => 'merchant.quote.responded',
            'entity_type' => 'merchant_quote',
            'entity_id' => $quote->getKey(),
            'performed_by' => $supplierId,
            'new_values' => ['status' => 'quoted'],
        ]);

        return ['ok' => true, 'quote' => $quote->fresh(['items.product'])];
    }

    public function accept(string $quoteId, string $userId): array
    {
        $quote = MerchantQuote::where('user_id', $userId)->find($quoteId);
        if (! $quote || $quote->status !== 'quoted') {
            return ['ok' => false, 'error' => 'Quote not found or not in quoted state'];
        }
        $quote->update(['status' => 'accepted']);
        $this->audit->log([
            'action' => 'merchant.quote.accepted',
            'entity_type' => 'merchant_quote',
            'entity_id' => $quote->getKey(),
            'performed_by' => $userId,
            'new_values' => ['status' => 'accepted'],
        ]);
        return ['ok' => true, 'quote' => $quote->fresh()];
    }

    public function reject(string $quoteId, string $userId): array
    {
        $quote = MerchantQuote::where('user_id', $userId)->find($quoteId);
        if (! $quote || ! in_array($quote->status, ['open', 'quoted'], true)) {
            return ['ok' => false, 'error' => 'Quote not found or not rejectable'];
        }
        $quote->update(['status' => 'rejected']);
        $this->audit->log([
            'action' => 'merchant.quote.rejected',
            'entity_type' => 'merchant_quote',
            'entity_id' => $quote->getKey(),
            'performed_by' => $userId,
            'new_values' => ['status' => 'rejected'],
        ]);
        return ['ok' => true, 'quote' => $quote->fresh()];
    }
}
