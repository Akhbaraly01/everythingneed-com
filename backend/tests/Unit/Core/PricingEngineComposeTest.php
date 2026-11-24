<?php

namespace Tests\Unit\Core;

use App\Services\Engines\PricingEngine;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Phase C — the canonical compose() contract. Every vertical calls this
 * method for its final payable total, so these invariants must hold.
 */
class PricingEngineComposeTest extends TestCase
{
    private PricingEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new PricingEngine();
    }

    #[Test]
    public function zero_tax_and_no_coupon_is_exactly_base_plus_fee(): void
    {
        $result = $this->engine->compose(123.45, 0, null, 6.55);

        self::assertSame(123.45, $result['subtotal']);
        self::assertSame(0.0, $result['discount']);
        self::assertSame(6.55, $result['fee']);
        self::assertSame(0.0, $result['tax']);
        self::assertSame(130.0, $result['total']);
    }

    #[Test]
    public function percentage_coupon_then_fee_then_tax_are_composed_in_order(): void
    {
        // 200 − 10% (=20) + 5 fee = 185 net; 10% tax = 18.50 → 203.50
        $result = $this->engine->compose(200.0, 10, ['type' => 'percentage', 'value' => 10], 5.0);

        self::assertSame(200.0, $result['subtotal']);
        self::assertSame(20.0, $result['discount']);
        self::assertSame(5.0, $result['fee']);
        self::assertSame(18.5, $result['tax']);
        self::assertSame(203.5, $result['total']);
    }

    #[Test]
    public function fixed_coupon_is_capped_at_the_subtotal(): void
    {
        $result = $this->engine->compose(25.0, 0, ['type' => 'fixed', 'value' => 100]);

        self::assertSame(25.0, $result['discount']);
        self::assertSame(0.0, $result['total']);
    }

    #[Test]
    public function negative_base_fee_and_tax_are_clamped_to_zero(): void
    {
        $result = $this->engine->compose(-10.0, -5, null, -3.0);

        self::assertSame(0.0, $result['subtotal']);
        self::assertSame(0.0, $result['fee']);
        self::assertSame(0.0, $result['tax']);
        self::assertSame(0.0, $result['total']);
    }

    #[Test]
    public function totals_are_always_rounded_to_two_decimals(): void
    {
        $result = $this->engine->compose(10.005, 7.5, ['type' => 'percentage', 'value' => 33.333], 1.115);

        self::assertSame(round($result['subtotal'], 2), $result['subtotal']);
        self::assertSame(round($result['discount'], 2), $result['discount']);
        self::assertSame(round($result['fee'], 2), $result['fee']);
        self::assertSame(round($result['tax'], 2), $result['tax']);
        self::assertSame(round($result['total'], 2), $result['total']);
    }
}
