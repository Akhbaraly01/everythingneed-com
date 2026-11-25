<?php

namespace Tests\Feature\Inventory;

use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\Inventory\Entities\StockLevel;
use Modules\Inventory\Entities\StockMovement;
use Modules\Products\Entities\Product;
use Modules\Vendors\Entities\Vendor;
use Tests\TestCase;

class StockNegativeGuardTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(): Product
    {
        $vendorUser = $this->createUser();
        $vendor = Vendor::create([
            'user_id' => $vendorUser->id,
            'store_name' => 'StockGuard Store',
            'category' => 'electronics',
        ]);

        return Product::create([
            'vendor_id' => $vendor->id,
            'name' => 'Stock Guard Widget',
            'category' => 'electronics',
            'price' => 10,
            'stock_quantity' => 50,
            'is_active' => true,
            'approved_at' => now(),
        ]);
    }

    private function actingAsInventoryAdmin(): void
    {
        $this->seed(PermissionSeeder::class);
        Cache::forget('rbac.matrix');
        $this->actingAs($this->createAdmin(), 'sanctum');
    }

    public function test_out_movement_cannot_drive_stock_below_zero(): void
    {
        $this->actingAsInventoryAdmin();
        $product = $this->makeProduct();
        StockLevel::create(['product_id' => $product->id, 'quantity' => 5, 'reorder_point' => 0]);

        $this->postJson('/api/stock/adjust', [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 3,
        ])->assertOk();
        $this->assertSame(2, (int) StockLevel::where('product_id', $product->id)->value('quantity'));

        $this->postJson('/api/stock/adjust', [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 5,
        ])->assertStatus(422)->assertJsonFragment(['message' => 'Insufficient stock']);

        $this->assertSame(2, (int) StockLevel::where('product_id', $product->id)->value('quantity'));
        $this->assertSame(1, StockMovement::where('product_id', $product->id)->where('type', 'out')->count());

        $this->postJson('/api/stock/adjust', [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 10,
        ])->assertOk();
        $this->assertSame(12, (int) StockLevel::where('product_id', $product->id)->value('quantity'));
    }

    public function test_out_movement_without_a_stock_row_is_rejected_without_creating_one(): void
    {
        $this->actingAsInventoryAdmin();
        $product = $this->makeProduct();

        $this->postJson('/api/stock/adjust', [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 1,
        ])->assertStatus(422)->assertJsonFragment(['message' => 'Insufficient stock']);

        $this->assertSame(0, StockLevel::where('product_id', $product->id)->count());
        $this->assertSame(0, StockMovement::where('product_id', $product->id)->count());
    }
}
