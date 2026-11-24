<?php

namespace App\Services\Engines;

class PricingEngine
{
    /**
     * Canonical single-price composition used by EVERY vertical.
     *
     * Module services own their domain math (distance, tiers, cost guides,
     * consultation fee schedules) and then delegate the final money
     * composition — discount, platform fee, tax, rounding — here. This is the
     * single source of truth for how a price becomes a payable total.
     *
     * With taxRate=0 and no coupon the result is exactly `base + fee`, so
     * adopting this method never changes an existing price.
     *
     * @return array{subtotal: float, discount: float, fee: float, tax_rate: float, tax: float, total: float}
     */
    public function compose(
        float $baseAmount,
        float $taxRate = 0,
        ?array $coupon = null,
        float $fee = 0,
    ): array {
        $subtotal = round(max(0.0, $baseAmount), 2);
        $discount = $coupon ? round($this->applyCoupon($subtotal, $coupon), 2) : 0.0;
        $fee = round(max(0.0, $fee), 2);
        $net = round(max(0.0, $subtotal - $discount + $fee), 2);
        $tax = round($net * (max(0.0, $taxRate) / 100), 2);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'fee' => $fee,
            'tax_rate' => $taxRate,
            'tax' => $tax,
            'total' => round($net + $tax, 2),
        ];
    }

    /**
     * Compute line total with tax and discount.
     * Centralizes all pricing math so modules don't duplicate it.
     */
    public function lineTotal(float $unitPrice, int $qty, float $taxRate = 0, float $discount = 0): float
    {
        $subtotal = $unitPrice * $qty;
        $afterDiscount = max(0, $subtotal - $discount);
        $tax = $afterDiscount * ($taxRate / 100);
        return round($afterDiscount + $tax, 2);
    }

    public function applyCoupon(float $subtotal, array $coupon): float
    {
        if (($coupon['type'] ?? null) === 'percentage') {
            return round($subtotal * ((float) $coupon['value'] / 100), 2);
        }
        return min($subtotal, (float) ($coupon['value'] ?? 0));
    }

    public function orderTotal(array $items, float $taxRate = 0, ?array $coupon = null, float $deliveryFee = 0): float
    {
        $subtotal = array_sum(array_map(fn($i) => $this->lineTotal((float)$i['unit_price'], (int)$i['quantity']), $items));
        $discount = $coupon ? $this->applyCoupon($subtotal, $coupon) : 0;
        $total = max(0, $subtotal - $discount + $deliveryFee);
        $tax = $total * ($taxRate / 100);
        return round($total + $tax, 2);
    }
}
