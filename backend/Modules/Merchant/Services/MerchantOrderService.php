<?php

namespace Modules\Merchant\Services;

use Core\Services\Contracts\AuditServiceInterface;
use Modules\Merchant\Entities\MerchantCart;
use Modules\Merchant\Entities\MerchantCartItem;
use Modules\Merchant\Entities\MerchantDelivery;
use Modules\Merchant\Entities\MerchantOrder;
use Modules\Merchant\Entities\MerchantOrderItem;
use Modules\Products\Entities\Product;

class MerchantOrderService
{
    public function __construct(
        private MerchantPricingService $pricing,
        private AuditServiceInterface $audit,
    ) {}

    public function place(string $userId, array $deliveryAddress, ?string $paymentReference = null): array
    {
        $cart = MerchantCart::where('user_id', $userId)
            ->where('status', 'active')
            ->with('items.product')
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            return ['ok' => false, 'error' => 'Cart is empty'];
        }

        $subtotal = 0.0;
        $lines = [];
        foreach ($cart->items as $item) {
            $product = $item->product;
            if (! $product || ! $product->is_active || is_null($product->approved_at)) {
                return ['ok' => false, 'error' => sprintf('Product %s is no longer available', $item->product_id)];
            }
            if ((int) $product->stock_quantity < (int) $item->quantity) {
                return ['ok' => false, 'error' => sprintf('Insufficient stock for %s', $product->name)];
            }
            $unitPrice = $this->pricing->unitPrice($product, (int) $item->quantity, $this->pricingGroupForUser($userId));
            $lineTotal = $unitPrice * (int) $item->quantity;
            $subtotal += $lineTotal;
            $lines[] = [
                'product_id' => $product->getKey(),
                'product_name' => $product->name,
                'quantity' => (int) $item->quantity,
                'unit_price' => round($unitPrice, 2),
                'line_total' => round($lineTotal, 2),
            ];
        }

        $tax = round($subtotal * 0.0, 2);
        $shipping = round(10.00, 2);
        $total = round($subtotal + $tax + $shipping, 2);

        $order = MerchantOrder::create([
            'reference' => 'MER-' . strtoupper(\Illuminate\Support\Str::uuid()->toString()),
            'user_id' => $userId,
            'cart_id' => $cart->getKey(),
            'status' => 'pending',
            'subtotal' => $subtotal,
            'tax' => $tax,
            'shipping' => $shipping,
            'total' => $total,
            'currency' => 'USD',
            'delivery_address' => $deliveryAddress,
            'payment_status' => $paymentReference ? 'paid' : 'unpaid',
            'payment_reference' => $paymentReference,
            'invoice_number' => null,
            'notes' => null,
        ]);

        foreach ($lines as $line) {
            MerchantOrderItem::create([
                'order_id' => $order->getKey(),
                'product_id' => $line['product_id'],
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'line_total' => $line['line_total'],
            ]);
        }

        MerchantDelivery::create([
            'merchant_order_id' => $order->getKey(),
            'carrier' => null,
            'tracking_number' => null,
            'status' => 'pending',
            'estimated_delivery' => null,
        ]);

        $cart->update(['status' => 'converted']);
        $cart->items()->delete();

        $this->audit->log([
            'action' => 'merchant.order.placed',
            'entity_type' => 'merchant_order',
            'entity_id' => $order->getKey(),
            'performed_by' => $userId,
            'new_values' => ['reference' => $order->reference, 'total' => $total],
        ]);

        return ['ok' => true, 'order' => $order->fresh(['items.product', 'delivery'])];
    }

    private function pricingGroupForUser(string $userId): ?string
    {
        return \Modules\Merchant\Entities\MerchantProfile::where('user_id', $userId)
            ->where('verification_status', 'verified')
            ->value('pricing_group');
    }
}
