<?php

namespace Tests\Feature\Checkout;

use Illuminate\Support\Facades\Gate;
use Modules\Checkout\Entities\Cart;
use Modules\Checkout\Entities\Checkout;
use Modules\Checkout\Policies\CartPolicy;
use Modules\Checkout\Policies\CheckoutPolicy;
use Modules\Orders\Entities\MedicineOrder;
use Modules\Orders\Entities\Order;
use Modules\Orders\Entities\OrderItem;
use Modules\Orders\Policies\MedicineOrderPolicy;
use Modules\Orders\Policies\OrderPolicy;
use Modules\Products\Entities\Product;
use Modules\Vendors\Entities\Vendor;
use Tests\TestCase;

/**
 * Phase 16 post-START Phase 5 + Phases 25-27 regression evidence.
 *
 * Covers G11 (CartPolicy / CheckoutPolicy), G12 (commerce OrderPolicy),
 * G13 (order-creation throttle), G14 (suspended-user API access) and
 * G15 (inactive product detail access).
 */
class CommercePolicySecurityTest extends TestCase
{
    private function vendorProduct(array $attributes = []): array
    {
        $vendorUser = $this->createVendorUser();
        $vendor = $this->createVendor($vendorUser);

        $product = Product::create(array_merge([
            'vendor_id' => $vendor->id,
            'name' => 'Policy Fixture Product',
            'description' => 'Fixture',
            'category' => 'electronics',
            'price' => 20,
            'stock_quantity' => 20,
            'is_active' => true,
            'approved_at' => now(),
        ], $attributes));

        return [$vendorUser, $vendor, $product];
    }

    private function orderFor(string $userId, array $attributes = []): Order
    {
        return Order::create(array_merge([
            'user_id' => $userId,
            'order_number' => 'POL-'.strtoupper(bin2hex(random_bytes(6))),
            'status' => Order::STATUS_PENDING,
            'shipping_address' => '1 Policy Way',
            'total_amount' => 40,
        ], $attributes));
    }

    // ── G11: policies exist and are really registered ─────────────

    public function test_commerce_policies_are_registered_for_the_right_subjects(): void
    {
        $this->assertInstanceOf(CartPolicy::class, Gate::getPolicyFor(Cart::class));
        $this->assertInstanceOf(CheckoutPolicy::class, Gate::getPolicyFor(Checkout::class));
        $this->assertInstanceOf(OrderPolicy::class, Gate::getPolicyFor(Order::class));
        $this->assertInstanceOf(MedicineOrderPolicy::class, Gate::getPolicyFor(MedicineOrder::class));
    }

    public function test_cart_policy_enforces_ownership_and_account_state(): void
    {
        $owner = $this->createUser();
        $stranger = $this->createUser();
        $suspended = $this->createUser(['suspended_at' => now()]);
        $cart = Cart::create(['user_id' => $owner->id]);

        $this->assertTrue(Gate::forUser($owner)->allows('view', $cart));
        $this->assertTrue(Gate::forUser($owner)->allows('addItem', $cart));
        $this->assertFalse(Gate::forUser($stranger)->allows('view', $cart));
        $this->assertFalse(Gate::forUser($stranger)->allows('removeItem', $cart));
        $this->assertFalse(Gate::forUser($owner)->allows('view', Cart::create(['user_id' => $stranger->id])));

        foreach (['view', 'addItem', 'updateItem', 'removeItem', 'clear', 'applyCoupon'] as $ability) {
            $this->assertFalse(
                Gate::forUser($suspended)->allows($ability, Cart::class),
                "Suspended account must not pass {$ability}"
            );
        }
    }

    public function test_checkout_policy_rejects_empty_or_foreign_carts(): void
    {
        [, , $product] = $this->vendorProduct();
        $owner = $this->createUser();
        $stranger = $this->createUser();
        $cart = Cart::create(['user_id' => $owner->id]);

        $this->assertTrue(Gate::forUser($owner)->allows('place', Checkout::class));
        $this->assertFalse(Gate::forUser($owner)->allows('place', [Checkout::class, $cart]), 'empty basket');
        $this->assertFalse(Gate::forUser($stranger)->allows('place', [Checkout::class, $cart]), 'foreign basket');
        $this->assertFalse(Gate::forUser($this->createUser(['suspended_at' => now()]))->allows('place', Checkout::class));

        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => $product->price,
        ]);

        $this->assertTrue(Gate::forUser($owner)->allows('place', [Checkout::class, $cart]));
        $this->assertTrue(Gate::forUser($owner)->allows('view', [Checkout::class, $cart]));
    }

    // ── G14: suspended account cannot trade through the API ────────

    public function test_suspended_user_is_blocked_from_cart_and_order_apis(): void
    {
        [, , $product] = $this->vendorProduct();
        $user = $this->createUser(['suspended_at' => now()]);
        $this->actingAs($user, 'sanctum');

        $this->getJson('/api/cart')->assertStatus(403);
        $this->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 1])->assertStatus(403);
        $this->postJson('/api/cart/coupon', ['code' => 'NOPE'])->assertStatus(403);
        $this->deleteJson('/api/cart')->assertStatus(403);
        $this->postJson('/api/product-orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'shipping_address' => '1 Policy Way',
        ])->assertStatus(403);

        $this->assertSame(0, Cart::count(), 'A blocked read must not create a cart row');
        $this->assertSame(0, Order::count());
    }

    public function test_active_user_can_use_the_cart_after_policy_wiring(): void
    {
        [, , $product] = $this->vendorProduct();
        $this->actingAsUser();

        $this->getJson('/api/cart')->assertOk();
        $this->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 2])
            ->assertOk();
        $this->getJson('/api/cart')->assertOk()->assertJsonPath('data.item_count', 2);
        $this->deleteJson('/api/cart')->assertOk();
    }

    // ── G12: policy now targets the commerce Order ────────────────

    public function test_commerce_order_policy_allows_owner_admin_and_fulfilling_vendor_only(): void
    {
        [$vendorUser, $vendor, $product] = $this->vendorProduct();
        $customer = $this->createUser();
        $stranger = $this->createUser();
        $order = $this->orderFor($customer->id);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'vendor_id' => $vendor->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => $product->price,
            'total_price' => $product->price,
        ]);

        $this->assertTrue(Gate::forUser($customer)->allows('view', $order));
        $this->assertTrue(Gate::forUser($vendorUser)->allows('view', $order), 'fulfilling vendor');
        $this->assertTrue(Gate::forUser($this->createAdmin())->allows('view', $order), 'staff');
        $this->assertFalse(Gate::forUser($stranger)->allows('view', $order));
        $this->assertFalse(Gate::forUser($stranger)->allows('track', $order));
        $this->assertFalse(Gate::forUser($stranger)->allows('cancel', $order));
        $this->assertFalse(Gate::forUser($stranger)->allows('complete', $order));
        $this->assertFalse(Gate::forUser($this->createUser(['suspended_at' => now()]))->allows('create', Order::class));
    }

    public function test_product_order_detail_uses_the_policy_for_idor(): void
    {
        $customer = $this->createUser();
        $order = $this->orderFor($customer->id);

        $this->actingAs($this->createUser(), 'sanctum')
            ->getJson("/api/product-orders/{$order->id}")
            ->assertStatus(403);
        $this->actingAs($this->createUser(), 'sanctum')
            ->getJson("/api/product-orders/{$order->id}/tracking")
            ->assertStatus(403);

        $this->actingAs($customer, 'sanctum')
            ->getJson("/api/product-orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $order->id);
    }

    // ── G13: explicit throttle on order creation ──────────────────

    public function test_order_creation_is_throttled_after_ten_attempts(): void
    {
        $this->actingAsUser();

        // Validation failures still consume the throttle bucket, so no
        // product/stock fixture is needed to prove the cap.
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/product-orders', ['items' => []])
                ->assertStatus(422);
        }

        $this->postJson('/api/product-orders', ['items' => []])
            ->assertStatus(429)
            ->assertJsonStructure(['message']);
    }

    // ── G15: product detail matches catalogue visibility ───────────

    public function test_inactive_and_unapproved_products_are_hidden_from_public_detail(): void
    {
        [$vendorUser, $vendor] = $this->vendorProduct();
        $live = Product::factory()->create(['vendor_id' => $vendor->id, 'name' => 'Live']);
        $inactive = Product::factory()->create([
            'vendor_id' => $vendor->id,
            'name' => 'Archived',
            'is_active' => false,
        ]);
        $unapproved = Product::factory()->create([
            'vendor_id' => $vendor->id,
            'name' => 'Draft',
            'approved_at' => null,
        ]);

        $this->getJson("/api/products/{$live->id}")->assertOk();
        $this->getJson("/api/products/{$inactive->id}")->assertStatus(404);
        $this->getJson("/api/products/{$unapproved->id}")->assertStatus(404);

        // The owning vendor and catalogue managers can still edit them.
        $this->actingAs($vendorUser, 'sanctum')
            ->getJson("/api/products/{$inactive->id}")
            ->assertOk();
        $this->actingAs($this->createAdmin(), 'sanctum')
            ->getJson("/api/products/{$unapproved->id}")
            ->assertOk();
    }
}
