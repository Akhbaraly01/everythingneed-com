<?php

namespace Tests\Feature\Merchant;

use Modules\Products\Entities\Product;
use Tests\TestCase;

class MerchantCartTest extends TestCase
{
    public function test_add_update_and_remove_bulk_cart_item(): void
    {
        $admin = $this->actingAsAdmin();
        $vendor = $this->createVendor($admin);

        $product = Product::factory()->create([
            'vendor_id' => $vendor->id,
            'price' => 40.00,
            'stock_quantity' => 10,
        ]);

        $add = $this->postJson('/api/merchant/cart', [
            'product_id' => $product->id,
            'quantity' => 3,
        ]);
        $add->assertStatus(201);
        $this->assertSame(3, $add->json('data.quantity'));
        $this->assertEqualsWithDelta(120.0, (float) $add->json('data.line_total'), 0.001);

        $cart = $this->getJson('/api/merchant/cart');
        $cart->assertStatus(200);
        $this->assertCount(1, $cart->json('data.items'));
        $this->assertEqualsWithDelta(120.0, (float) $cart->json('meta.total'), 0.001);

        $this->putJson('/api/merchant/cart/' . $add->json('data.id'), [
            'quantity' => 5,
        ])->assertStatus(200);

        $cart = $this->getJson('/api/merchant/cart');
        $this->assertEqualsWithDelta(200.0, (float) $cart->json('meta.total'), 0.001);

        $this->putJson('/api/merchant/cart/' . $add->json('data.id'), [
            'quantity' => 99,
        ])->assertStatus(422);

        $this->deleteJson('/api/merchant/cart/' . $add->json('data.id'))->assertStatus(200);
        $this->getJson('/api/merchant/cart')
            ->assertJson(['meta' => ['items' => 0]]);
    }

    public function test_cart_requires_authentication(): void
    {
        $this->getJson('/api/merchant/cart')->assertStatus(401);
    }
}
