<?php

namespace Tests\Feature\Merchant;

use Modules\Merchant\Entities\MerchantCart;
use Modules\Merchant\Entities\MerchantOrder;
use Modules\Products\Entities\Product;
use Tests\TestCase;

class MerchantOrderTest extends TestCase
{
    public function test_place_order_computes_totals_server_side_and_creates_delivery(): void
    {
        $admin = $this->actingAsAdmin();
        $vendor = $this->createVendor($admin);

        $p1 = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 100.00, 'stock_quantity' => 10]);
        $p2 = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 25.50, 'stock_quantity' => 4]);

        $this->postJson('/api/merchant/cart', ['product_id' => $p1->id, 'quantity' => 2]);
        $this->postJson('/api/merchant/cart', ['product_id' => $p2->id, 'quantity' => 3]);

        $response = $this->postJson('/api/merchant/orders', [
            'delivery_address' => [
                'country' => 'GH',
                'city' => 'Accra',
                'address_line_1' => '123 Market Street',
                'district' => 'Cantonments',
            ],
        ]);

        $response->assertStatus(201);
        $order = $response->json('data');
        $this->assertSame('pending', $order['status']);
        $this->assertSame('unpaid', $order['payment_status']);
        $this->assertEqualsWithDelta(276.5, (float) $order['subtotal'], 0.001);
        $this->assertEqualsWithDelta(286.5, (float) $order['total'], 0.001);

        $this->assertDatabaseHas('merchant_orders', ['id' => $order['id'], 'user_id' => $admin->id]);
        $this->assertDatabaseHas('merchant_deliveries', ['merchant_order_id' => $order['id'], 'status' => 'pending']);
        $this->assertSame('converted', MerchantCart::where('user_id', $admin->id)->value('status'));
        $this->assertCount(2, $order['items']);
    }

    public function test_empty_cart_cannot_be_ordered(): void
    {
        $admin = $this->actingAsAdmin();

        $this->postJson('/api/merchant/orders', [
            'delivery_address' => ['country' => 'GH', 'city' => 'Accra', 'address_line_1' => '1 x'],
        ])->assertStatus(422);
    }
}

