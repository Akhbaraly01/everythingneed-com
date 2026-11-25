<?php

namespace Tests\Feature\Merchant;

use Modules\Inventory\Entities\StockMovement;
use Modules\Merchant\Entities\MerchantCart;
use Modules\Merchant\Entities\MerchantCartItem;
use Modules\Merchant\Entities\MerchantOrder;
use Modules\Payments\Entities\Payment;
use Modules\Products\Entities\Product;
use Tests\TestCase;

class MerchantOrderTest extends TestCase
{
    private function deliveryAddress(): array
    {
        return [
            'country' => 'GH',
            'city' => 'Accra',
            'address_line_1' => '123 Market Street',
            'district' => 'Cantonments',
        ];
    }

    public function test_place_order_computes_totals_server_side_and_creates_delivery(): void
    {
        $admin = $this->actingAsAdmin();
        $vendor = $this->createVendor($admin);

        $p1 = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 100.00, 'stock_quantity' => 10]);
        $p2 = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 25.50, 'stock_quantity' => 4]);

        $this->postJson('/api/merchant/cart', ['product_id' => $p1->id, 'quantity' => 2]);
        $this->postJson('/api/merchant/cart', ['product_id' => $p2->id, 'quantity' => 3]);

        $response = $this->postJson('/api/merchant/orders', [
            'delivery_address' => $this->deliveryAddress(),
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

    public function test_client_supplied_payment_reference_cannot_mark_order_paid(): void
    {
        $admin = $this->actingAsAdmin();
        $vendor = $this->createVendor($admin);
        $product = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 100.00, 'stock_quantity' => 5]);

        $this->postJson('/api/merchant/cart', ['product_id' => $product->id, 'quantity' => 1])
            ->assertStatus(201);

        $response = $this->postJson('/api/merchant/orders', [
            'delivery_address' => $this->deliveryAddress(),
            'payment_reference' => 'FAKE-PAYMENT-RECEIPT',
        ]);

        $response->assertStatus(201)->assertJsonPath('data.payment_status', 'unpaid');

        $order = MerchantOrder::findOrFail($response->json('data.id'));
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertNull($order->payment_reference);
        $this->assertSame(0, Payment::count());
    }

    public function test_verified_payment_reference_marks_order_paid(): void
    {
        $admin = $this->actingAsAdmin();
        $vendor = $this->createVendor($admin);
        $product = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 100.00, 'stock_quantity' => 5]);

        $payment = Payment::create([
            'user_id' => $admin->id,
            'amount' => 110.00,
            'currency' => 'USD',
            'status' => Payment::STATUS_SUCCEEDED,
            'method' => 'card',
            'reference' => 'PAY-MERCHANT-VERIFIED',
        ]);

        $this->postJson('/api/merchant/cart', ['product_id' => $product->id, 'quantity' => 1])
            ->assertStatus(201);

        $response = $this->postJson('/api/merchant/orders', [
            'delivery_address' => $this->deliveryAddress(),
            'payment_reference' => $payment->reference,
        ]);

        $response->assertStatus(201)->assertJsonPath('data.payment_status', 'paid');
        $this->assertSame($payment->reference, MerchantOrder::findOrFail($response->json('data.id'))->payment_reference);
    }

    public function test_order_consumes_stock_and_rejects_oversell(): void
    {
        $admin = $this->actingAsAdmin();
        $vendor = $this->createVendor($admin);
        $product = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 100.00, 'stock_quantity' => 2]);

        $this->postJson('/api/merchant/cart', ['product_id' => $product->id, 'quantity' => 2])
            ->assertStatus(201);
        $this->postJson('/api/merchant/orders', ['delivery_address' => $this->deliveryAddress()])
            ->assertStatus(201);

        $this->assertSame(0, (int) $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 2,
        ]);

        $secondCart = MerchantCart::create(['user_id' => $admin->id, 'status' => 'active']);
        MerchantCartItem::create([
            'cart_id' => $secondCart->getKey(),
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 100.00,
            'line_total' => 100.00,
        ]);

        $this->postJson('/api/merchant/orders', ['delivery_address' => $this->deliveryAddress()])
            ->assertStatus(422);

        $this->assertSame(0, (int) $product->fresh()->stock_quantity);
        $this->assertSame(1, StockMovement::where('product_id', $product->id)->count());
        $this->assertSame(1, MerchantOrder::where('user_id', $admin->id)->count());
    }
}
