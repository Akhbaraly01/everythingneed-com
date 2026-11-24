<?php

namespace Tests\Feature\Merchant;

use Modules\Products\Entities\Product;
use Tests\TestCase;

class MerchantQuoteTest extends TestCase
{
    public function test_customer_requests_quote_supplier_responds_customer_accepts(): void
    {
        $admin = $this->actingAsAdmin();
        $vendor = $this->createVendor($admin);
        $product = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 50.00, 'stock_quantity' => 10]);

        $create = $this->postJson('/api/merchant/quotes', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'notes' => 'Urgent',
        ]);
        $create->assertStatus(201);
        $this->assertSame('open', $create->json('data.status'));
        $this->assertEqualsWithDelta(100.0, (float) $create->json('data.total'), 0.001);
        $quoteId = $create->json('data.id');

        $respond = $this->postJson('/api/merchant/quotes/' . $quoteId . '/respond', [
            'items' => [['product_id' => $product->id, 'unit_price' => 45.00]],
            'notes' => 'Can do 45 each',
        ]);
        $respond->assertStatus(200);
        $this->assertSame('quoted', $respond->json('data.status'));
        $this->assertEqualsWithDelta(90.0, (float) $respond->json('data.total'), 0.001);

        $accept = $this->postJson('/api/merchant/quotes/' . $quoteId . '/accept');
        $accept->assertStatus(200);
        $this->assertSame('accepted', $accept->json('data.status'));

        $this->assertDatabaseHas('merchant_quotes', ['id' => $quoteId, 'status' => 'accepted']);
    }

    public function test_customer_can_reject_quote(): void
    {
        $admin = $this->actingAsAdmin();
        $vendor = $this->createVendor($admin);
        $product = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 10.00, 'stock_quantity' => 5]);

        $create = $this->postJson('/api/merchant/quotes', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);
        $quoteId = $create->json('data.id');

        $reject = $this->postJson('/api/merchant/quotes/' . $quoteId . '/reject');
        $reject->assertStatus(200);
        $this->assertSame('rejected', $reject->json('data.status'));

        $this->assertDatabaseHas('merchant_quotes', ['id' => $quoteId, 'status' => 'rejected']);
    }
}
