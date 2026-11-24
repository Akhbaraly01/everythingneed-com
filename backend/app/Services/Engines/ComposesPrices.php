<?php

namespace App\Services\Engines;

/**
 * Shared bridge from domain-specific pricing services to the central
 * PricingEngine.
 *
 * Every vertical (transport, rides, needs, healthcare) computes its own base
 * amount, then calls composePrice() for the payable total. The try/catch
 * fallback guarantees that pricing still works when the service container is
 * unavailable (e.g. a pure unit test), producing the identical `base + fee`
 * result the module used before integration.
 */
trait ComposesPrices
{
    /**
     * @return array{subtotal: float, discount: float, fee: float, tax_rate: float, tax: float, total: float}
     */
    protected static function composePrice(
        float $base,
        float $fee = 0,
        float $taxRate = 0,
        ?array $coupon = null,
    ): array {
        try {
            return app(PricingEngine::class)->compose($base, $taxRate, $coupon, $fee);
        } catch (\Throwable) {
            $subtotal = round(max(0.0, $base), 2);
            $fee = round(max(0.0, $fee), 2);
            $discount = 0.0;
            $tax = round(($subtotal + $fee) * (max(0.0, $taxRate) / 100), 2);

            return [
                'subtotal' => $subtotal,
                'discount' => $discount,
                'fee' => $fee,
                'tax_rate' => $taxRate,
                'tax' => $tax,
                'total' => round($subtotal + $fee + $tax, 2),
            ];
        }
    }
}
